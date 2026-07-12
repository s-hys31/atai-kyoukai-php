# Artifact selection

| User intent | Command | Result |
|---|---|---|
| Validate the model | `lint` | Diagnostics only |
| Visually review lower/upper boundaries and partitions | `matrix` | Markdown coverage matrix |
| See concrete inputs to apply | `cases` | Markdown Test Case list |
| Audit why each input exists | `coverage` | Markdown Coverage Item list |
| Feed another program or preserve a stable contract | `derive` | Canonical JSON v1 |
| Continue work in a spreadsheet or company template | `csv` | CSV Test Case data |
| Share a self-contained human-readable report | `html` | Static HTML containing matrix, cases, and Coverage Items |
| Review a definition change | `diff` | Added, removed, changed, and unchanged Coverage Items |

Coverage Items are design requirements: each records a factor, constraint, position or partition, and derived value. Test Cases are concrete input maps. Identical input maps may satisfy multiple Coverage Items and are intentionally merged into one Test Case.

Use `matrix` to answer “are the intended boundaries represented?” and `cases` to answer “what values must the test harness apply?” Neither artifact supplies business expectations.
