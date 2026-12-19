"""Turn the retained timing reproduction into a strict real-page contrast regression."""
import hashlib
import json
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[3]
source = out/'theme-timing.cjs'
destination = out/'theme-contrast.cjs'
assert not destination.exists()
code = source.read_text(encoding='utf-8')
helper = '''function frameContrast(frame) {
    const rgba = value => { const n=value.match(/[\\d.]+/g).map(Number); assert.ok(n.length===3 || n.length===4); return [...n.slice(0,3),n[3]??1]; };
    const blend = (color,bg) => color.slice(0,3).map((n,i)=>n*color[3]+bg[i]*(1-color[3]));
    let bg=[255,255,255];
    for(const ancestor of [...frame.ancestors].reverse()) bg=blend(rgba(ancestor.background),bg);
    const fg=blend(rgba(frame.ancestors[0].color),bg);
    const luminance = rgb => rgb.map(n=>n/255).map(n=>n<=.04045?n/12.92:((n+.055)/1.055)**2.4).reduce((s,n,i)=>s+n*[.2126,.7152,.0722][i],0);
    const [light,dark]=[luminance(fg),luminance(bg)].sort((a,b)=>b-a);
    return (light+.05)/(dark+.05);
}
assert.equal(frameContrast({ancestors:[{color:'rgb(0, 0, 0)',background:'rgb(255, 255, 255)'}]}),21);
'''
assert code.count('let browser;') == 1
code = code.replace('let browser;',helper+'let browser;',1)
code = code.replace('theme-timing-results.json','theme-contrast-results.json').replace('theme-timing-','theme-contrast-')
old = "fs.writeFileSync(path.join(out,'theme-contrast-results.json'),JSON.stringify(results,null,2));"
assert code.count(old) == 2
code = code.replace(old,old+"\n            assert.ok(frames.every(frame=>frameContrast(frame)>=4.5), `${motion} ${method} ${iteration}: unreadable theme-transition frame`);",1)
code = code.replace('PASS: 16 actual-page timing characterizations; diagnostic only, not contrast acceptance.','PASS: 16 actual-page theme cycles retain at least 4.5:1 term-text contrast in every captured frame.')
destination.write_text(code,encoding='utf-8')
php_source = out/'ThemeTimingBrowserTest.php'
php = php_source.read_bytes().replace(b'class ThemeTimingBrowserTest extends',b'class ThemeContrastBrowserTest extends',1).replace(b'/theme-timing.cjs',b'/theme-contrast.cjs',1)
php_destination = out/'ThemeContrastBrowserTest.php'
assert not php_destination.exists()
php_destination.write_bytes(php)
record = {'purpose':'Strict regression for the measured reduced-motion term-text failure, not merely a wait before scanning.',
    'changes':'Existing timing sampling/login/guards/deadlines preserved; new per-frame composited contrast assertion, output names and class name.',
    'sha256':{str(p.relative_to(root)):hashlib.sha256(p.read_bytes()).hexdigest() for p in [source,php_source,destination,php_destination]},
    'limits':'One actual term-label target at 320px, 16 cycles across normal/reduced motion and real/legacy theme methods; broader page and role gates remain separate.'}
target = out/'batch-2b-theme-contrast-fixture-review.json'
assert not target.exists()
target.write_text(json.dumps(record,indent=2),encoding='utf-8')
print('Prepared strict per-frame contrast regression; original timing evidence retained.')
