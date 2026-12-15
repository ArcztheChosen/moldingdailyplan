# Sub-agents: who does what

Docs: https://code.claude.com/docs/en/sub-agents

## Roles
| Agent | Model | Job | Changes files? |
|---|---|---|---|
| `opus-planner` | Opus | Plan a feature or a multi-file change | No |
| `sonnet-coder` | Sonnet | Write code from a clear plan (small changes: the main Sonnet session does them) | Yes, never commits |
| `haiku-helper` | Haiku | Commit, push, code comments. Not a coder | Comments only |
| `haiku-finder` | Haiku | Find things in the code | No |
| `ui-ux-designer` | Sonnet | UI/UX: user flow, design and styling, Figma, CSS, Tailwind (not in this project: hand-written CSS only) | Yes, never commits |

Flow for a feature: `opus-planner` plans -> you approve -> code -> `haiku-helper` pushes (only when you say so).

## Where the files are
| Folder | Used in |
|---|---|
| `C:\Users\IT-08\.claude\agents\` | every project on this PC |
| `<project>\.claude\agents\` | that project only; wins over the same name above |

This project has its own copies (with its rules: public repository, database read only, UI words). Another PC: copy the folder `C:\Users\IT-08\.claude\agents\` to the same place there.

## How to use
- Type `@` and pick the agent, or name it: "push with haiku-helper".
- `haiku-helper` is also picked by itself for push and comments ("Use proactively" in its description); not guaranteed, so name it when it matters.
- A new or edited file is picked up in a few seconds, no restart.
- An agent starts with no memory of the chat: say which files and what result you want.

## A new agent
A `.md` file in one of the folders above:

```markdown
---
name: my-agent
description: When Claude should use it.
model: haiku
tools: Read, Grep, Glob
---
Its rules.
```

`name` and `description` are required. `model`: `haiku`, `sonnet`, `opus` or `inherit`. Give only the tools it needs. `omitClaudeMd: true` skips `CLAUDE.md` to save tokens (only when the rules are written in the agent file).

## Cost
Each agent reads its own context, so a tiny job can cost more than doing it in the chat. It pays off when the job reads a lot (searches, many comments, big commits).
