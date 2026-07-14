# Artifact selection

| User intent | Command | Result |
|---|---|---|
| Validate the model | `lint` | Diagnostics only |
| Visually review lower/upper boundaries and partitions | `matrix` | Markdown coverage matrix |
| See concrete inputs to apply | `cases` | Markdown Test Case list |
| Audit why each input exists | `coverage` | Markdown Coverage Item list |
| Feed another program or preserve a stable contract | `derive` | Canonical JSON v2 |
| Continue work in a spreadsheet or company template | `csv` | CSV Test Case data |
| Share a self-contained human-readable report | `html` | Static HTML containing matrix, cases, and Coverage Items |
| Review a definition change | `diff` | Added, removed, changed, and unchanged Coverage Items |

Coverage Items are design requirements: each records a dimension, partition, projected value, boundary provenance, and concrete Fixture. Test Cases are concrete Fixtures. Identical Fixtures may satisfy multiple Coverage Items and are intentionally merged into one Test Case.

Use `matrix` to answer “are the intended boundaries represented?” and `cases` to answer “what request and precondition Fixtures must the test harness apply?” Expectations appear only when a human authored them in the Definition.
