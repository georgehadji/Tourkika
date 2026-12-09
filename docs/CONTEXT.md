# docs — ideas and decisions

One job: hold what was decided and why, before or beside the code.

## Inputs
- `ideas/` holds one file per idea: problem, chosen direction, assumptions to test, first version, what is left out, open questions.

Do NOT load: every idea file. Open the one the task names.

## Process
1. A new idea is a new file in `ideas/`, named by its subject in lower-case Latin letters with hyphens.
2. An idea file is not a specification. When code exists, the unit's `CONTEXT.md` describes it and links back here.
3. When a decision changes, edit the idea file. Do not add a second file for the same idea.

## Outputs
- One markdown file per idea.

## Human check
The owner confirms the direction before any code is written.
