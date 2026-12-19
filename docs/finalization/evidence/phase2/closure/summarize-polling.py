"""Validate the live reproduction evidence, not desired corrected behavior."""
import json
from pathlib import Path

out = Path(__file__).resolve().parent
runs = []
for label in ['poll-2','poll-3','poll-4']:
    directory = out / 'browser-artifacts' / label
    probe = json.loads((directory / 'probe-results.json').read_text(encoding='utf-8'))
    proof = json.loads((directory / 'database-proof.json').read_text(encoding='utf-8'))
    events = [json.loads(line) for line in (directory / 'session-events.jsonl').read_text(encoding='utf-8').splitlines()]
    cases = {s['label']:s for s in probe['scenarios']}
    assert not probe.get('error')
    assert cases['save-control']['successInServerHtml']
    for case in ['save-interleaved','save-three-polls','save-concurrent','save-slow-network','result-failed-interleaved']:
        assert cases[case]['successInServerHtml'] is False, (label,case)
    assert cases['validation-control']['errorsInServerHtml'] and cases['validation-control']['oldRoomRetained']
    assert not cases['validation-interleaved']['errorsInServerHtml'] and not cases['validation-interleaved']['oldRoomRetained']
    assert cases['result-passed-control']['successInServerHtml']
    assert not cases['result-stale-interleaved']['errorsInServerHtml']
    assert not cases['profile-language-interleaved']['languageFeedback']
    if label != 'poll-2':
        assert cases['result-stale-control']['errorsInServerHtml']
        assert cases['result-validation-control']['errorsInServerHtml']
        assert not cases['result-validation-interleaved']['errorsInServerHtml']
        assert cases['profile-language-control']['languageFeedback']
    assert proof['database'] == 'dtc_testing' and len(proof['sessions']) == 8
    assert proof['attempt']['version'] == 3 and proof['attempt']['outcome'] == 'failed'
    assert proof['events'] == 7 and proof['payments'] == 0 and proof['student_profiles'] == 0
    assert all(e['driver'] == 'file' and e['handler'] == 'Illuminate\\Session\\FileSessionHandler' for e in events)
    assert len({e['session_hash'] for e in events}) == 1
    def event(tag, phase):
        return next(e for e in events if e['tag'] == tag and e['phase'] == phase)
    held_read = event('save-concurrent-held','after-session-read')
    held_save = event('save-concurrent-held','before-session-save')
    post_read = event('save-concurrent-post','after-session-read')
    post_save = event('save-concurrent-post','before-session-save')
    assert held_read['pid'] != post_read['pid']
    assert held_read['time'] < post_read['time'] <= post_save['time'] < held_save['time']
    assert post_save['success_present'] and not held_save['success_present']
    poll_tags = {e['tag'] for e in events if e['path'] == 'notifications/poll'}
    for tag in poll_tags:
        read = event(tag,'after-session-read')
        saved = event(tag,'before-session-save')
        assert read['last_user_activity_at'] == saved['last_user_activity_at'], tag
    runs.append({'run':label,'scenarios':len(cases),'saved_sessions':len(proof['sessions']),
        'result_version':proof['attempt']['version'],'result_outcome':proof['attempt']['outcome'],
        'same_session_file_handler':True,'concurrent_distinct_php_processes':True,
        'concurrent_order':{k:v for k,v in [('poll_read',held_read['time']),('post_read',post_read['time']),('post_response',post_save['time']),('poll_response',held_save['time'])]},
        'poll_did_not_renew_activity_marker':True,'console_errors':len(probe['console']),
        'network_failures':probe['network'] and [r for r in probe['network'] if r['event']=='failed'],
        'real_browser_poll_responses':sum(r['event']=='browser-poll' and r['status']==200 for r in probe['network'])})
summary = {'verification':'PASS','application_behavior':'FAIL — REL-03 remains open in Batch 2',
    'core_repetitions':3,'expanded_controls_repetitions':2,'runs':runs,
    'scope':'Real authenticated Edge requests and real middleware on two guarded ephemeral PHP servers; shared file sessions and synthetic dtc_testing. Browser POST redirects are held while polls finish; concurrent case holds one poll after its session read until the other process saves the POST. No live operational records or source changes.'}
(out / 'polling-summary.json').write_text(json.dumps(summary,indent=2),encoding='utf-8')
print(json.dumps(summary,indent=2))
