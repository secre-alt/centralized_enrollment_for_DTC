// Static inventory complements real-browser checks; it does not establish reachability.
const fs=require('node:fs');
const path=require('node:path');
const before=process.argv.includes('--before');
const output=path.resolve(__dirname,'../../storage/framework/testing/confirmation-standardization');
fs.mkdirSync(output,{recursive:true});
const entries=[];
function read(file){
    const snapshot=path.join(output,file.replaceAll('/','__')+'.before');
    if(before&&fs.existsSync(snapshot))return fs.readFileSync(snapshot,'utf8');
    return fs.readFileSync(file,'utf8');
}
function add(file,source,index,kind,text){entries.push({file,line:source.slice(0,index).split('\n').length,kind,
    title:text.match(/data-dtc-confirm-title="([^"]*)"/)?.[1]||text.match(/title:\s*'([^']*)'/)?.[1]||'',
    label:text.match(/data-dtc-confirm-ok="([^"]*)"/)?.[1]||text.match(/okLabel:\s*'([^']*)'/)?.[1]||'',
    cancel:text.match(/data-dtc-confirm-cancel="([^"]*)"/)?.[1]||'Cancel',source:text});}
function walk(dir){for(const item of fs.readdirSync(dir,{withFileTypes:true})){
    const file=dir+'/'+item.name;if(item.isDirectory()){walk(file);continue;}
    if(!file.endsWith('.blade.php')&&!file.endsWith('.js')||file.includes('.min.'))continue;
    let source=read(file).replace(/\{\{--[\s\S]*?--\}\}/g,comment=>comment.replace(/[^\r\n]/g,' '));
    if(before&&file==='public/js/dashboard-avatar.js'){
        // This file had no local modifications at inventory time; the original separate preview is recorded below.
        continue;
    }
    for(const match of source.matchAll(/<(?:button|a)\b(?:[^>"']|"[^"]*"|'[^']*')*>/g)){
        if(/\bdata-dtc-confirm(?:\s|>)/.test(match[0]))add(file,source,match.index,'declarative',match[0]);
    }
    for(const match of source.matchAll(/@method\(['"]DELETE['"]\)/g)){
        const start=source.lastIndexOf('<form',match.index),end=source.indexOf('</form>',match.index);
        const form=source.slice(start,end+7);
        if(!form.includes('data-dtc-confirm'))add(file,source,start,'automatic delete form',form);
    }
    for(const match of source.matchAll(/window\.dtcConfirm\.open\(\{[\s\S]*?\}\);/g))add(file,source,match.index,'programmatic',match[0]);
    for(const match of source.matchAll(/(?:logoBtn|faviconBtn)\.setAttribute\('data-dtc-confirm-title'[\s\S]*?setAttribute\('data-dtc-confirm-form'[^\n]+/g))add(file,source,match.index,'runtime attributes',match[0]);
}}
walk('resources/views');walk('public/js');
if(before)entries.push({file:'resources/views/portal/partials/dashboard-avatar-modals.blade.php',line:29,kind:'separate Bootstrap photo confirmation',title:'Use this profile photo?',label:'Save photo',cancel:'Cancel'});
const suffix=before?'before':'after';
fs.writeFileSync(path.join(output,`inventory-${suffix}.json`),JSON.stringify(entries,null,2));
console.log(`${entries.length} confirmation entry points inventoried (${suffix}).`);
for(const e of entries)console.log(`${e.file}:${e.line} [${e.kind}] ${e.title} | ${e.label}`);
