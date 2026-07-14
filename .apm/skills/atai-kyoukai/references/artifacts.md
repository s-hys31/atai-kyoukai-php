# Artifact selection

| User intent | Command | Result |
|---|---|---|
| Validate the model | `lint` | Diagnostics plus excluded candidate summary |
| Visually review lower/upper boundaries and partitions | `matrix` | Markdown coverage matrix plus exclusions |
| See concrete inputs to apply | `cases` | Markdown Test Case list |
| Audit why each input exists or was excluded | `coverage` | Markdown feasible and excluded Coverage Item lists |
| Feed another program or preserve a stable contract | `derive` | Canonical JSON v3 with DB constraints and exclusions |
| Continue work in a spreadsheet or company template | `csv` | CSV Test Case data |
| Share a self-contained human-readable report | `html` | Static HTML containing matrix, cases, and Coverage Items |
| Review a definition change | `diff` | Coverage Item and exclusion transitions and changes |

Coverage Items are design requirements: each records a dimension, partition, projected value, boundary provenance, and concrete Fixture. Test Cases are concrete Fixtures. Identical Fixtures may satisfy multiple Coverage Items and are intentionally merged into one Test Case.

Use `matrix` to answer “are the intended boundaries represented?” and `cases` to answer “what request and precondition Fixtures must the test harness apply?” Expectations appear only when a human authored them in the Definition.

Canonical JSON v3 separates `coverageItems` from `exclusions`. Each exclusion retains the would-be stable Coverage ID, projected value, boundary origins, violated constraint IDs, codes, row indexes, and messages. `testCases`, `cases`, and `csv` contain feasible Fixtures only.
