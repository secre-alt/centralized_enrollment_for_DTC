# Withdrawn early Batch 1 work

These artifacts record work begun while a batch-number clarification was pending. The user selected **Batch 0 only**. The dependency update and draft migration test were withdrawn, original lockfile bytes/vendor versions restored, and the disposable MySQL instance stopped and its binaries/data removed. No operational schema/data/server changes occurred.

The zero-advisory response and draft upgrade test belong to a withdrawn candidate. They cannot certify the current original baseline. The draft test failure compared an unrefreshed Eloquent instance against a refreshed database row; it is not an application data-loss finding. Its source is archived here solely for transparency and is outside configured test directories.

Current restoration proof: `../batch1-withdrawal.json`. Current security result: `../composer-audit-restored.json`. Current regression logs have `batch0` names. No later implementation batch is authorized by these artifacts.
