const { test } = require('node:test');
const assert = require('node:assert/strict');
const { spawn, spawnSync } = require('node:child_process');
const { once } = require('node:events');

test('QA commands refuse overlapping runs before touching the database or reports', async () => {
    const holder = spawn('php', ['-r',
        "if (!is_dir('storage/framework/testing')) mkdir('storage/framework/testing',0777,true); $f=fopen('storage/framework/testing/qa.lock','c'); if (!flock($f,LOCK_EX|LOCK_NB)) { echo 'already held'; exit; } echo 'held'; fflush(STDOUT); fgets(STDIN);"
    ], { windowsHide: true });
    try {
        await once(holder.stdout, 'data');
        for (const mode of ['all', 'e2e']) {
            const result = spawnSync('php', ['tests/e2e/locked.php', mode], { encoding: 'utf8', windowsHide: true });
            assert.equal(result.status, 2);
            assert.match(result.stderr, /Another QA run owns dtc_testing/);
        }
    } finally {
        holder.stdin.end('\n');
        if (holder.exitCode === null) await once(holder, 'exit');
    }
});
