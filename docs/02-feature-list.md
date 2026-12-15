# Loomora: Feature List (A2, v0.1)

Priority: **Must** = needed for that release to ship. **Should** = planned in that release if time allows. **Later** = after the four releases.

## R1 Today
| Feature | Priority |
|---|---|
| To-do: add, edit, delete, check off (title, optional due date, category color) | Must |
| Today screen: to-do list as main view | Must |
| Fixed weekly schedule: add items with time and repeat days | Must |
| Schedule strip: Now + Next, tap to expand the full day | Must |
| Week view of the schedule (day strip on phone, 7 columns on tablet/desktop) | Must |
| "Only today" vs "All repeats" when editing a repeating schedule item | Must |
| Unfinished to-dos carry over with "Overdue" badge | Must |
| Guest mode (local storage) | Must |
| Account: email and Google, guest data migrates on signup | Must |
| Streak counter (day counts if 1+ item checked off) | Must |
| Check-off stamp animation, progress ring | Should |
| Settings (name, sign out, delete account) | Should |
| Feedback button | Should |
| Installable PWA, offline-friendly | Should |
| Copy a day to other days | Should |

## R2 Repeat, subtasks, reminders
| Feature | Priority |
|---|---|
| Subtasks inside a to-do | Must |
| Repeating to-dos (daily, weekly, custom days) | Must |
| In-app reminders | Must |
| Priority and notes on a to-do | Should |
| Push notifications for signed-in to-do reminders | Should (current v2) |

## R3 Focus
| Feature | Priority |
|---|---|
| Focus timer attached to a to-do or schedule item | Must |
| Countdown timer (25 / 50 / 90 min presets + custom) | Must |
| Stopwatch with laps (1/100 s) | Must |
| Time tracking from sessions | Must |
| Timer history | Should |
| Timer-end sound with mute | Should |

## R4 Review
| Feature | Priority |
|---|---|
| Analytics (completion trends, focus time, streak history) | Must |
| Notes (standalone and attached to items) | Must |
| Weekly recap | Should |
| Plan vs Reality | Should |

## After R4
Khmer language, accessibility and performance polish, Focus timer end push notifications, quick-add by typing ("Gym 6pm Mon-Fri"), shareable stamp card, data export.

## Out of scope
Multiple themes (one neo-brutalism identity), teams/sharing, native mobile apps.

## Added 2026-11-19 (from the Daycraft analysis, docs/research/)
See the same section in the frontend repo's `docs/02-feature-list.md`.

Trackers history on Insights (owner request 2026-12-15, Should, current v2): per day water, mood, energy and habits ticked for a date range, so Insights can chart them. Backend work: `GET /stats/trackers` (B-064). Backend work: subtasks, priority, notes, repeats, reminders, soft delete, time format and week start, daily intention, `has_password` (B-019 to B-025); sessions, stats, notes API and presets follow in R3 and R4.

## Added 2026-11-28 (owner request: AI chat)
Ask Loomora, an AI chat for signed-in users (Should, current v2): see the same section in the frontend repo's `docs/02-feature-list.md`. Backend work: `POST /assistant/messages` (B-059), designed in `docs/B-058-ai-assistant-design.md` with its help guide `docs/B-058-assistant-help-guide.md`.

## Added 2026-12-15 (owner request: life dashboard trackers)
Daily trackers on Today, for everyone (Should, current v2): water glasses (goal 8), mood (heavy to bright), energy (1 to 5), and a habits checklist ticked per day. The owner chose these from a "whole life in one place" dashboard reference; its skin-care routine was left out on purpose (not for every person). Groceries, money and a month calendar are not included. Backend work: `GET`/`PUT /days/{date}/log` and the `/habits` endpoints (B-062). See the same section in the frontend repo's `docs/02-feature-list.md`.
