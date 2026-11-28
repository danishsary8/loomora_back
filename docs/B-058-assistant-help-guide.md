# Ask Loomora: help guide (draft for B-058)

This is the knowledge the assistant answers support questions from. B-059 moves it to `resources/assistant/help-guide.en.md` and sends it with every request.

Rules for editing:
- Use the exact button and field labels from `src/i18n/en.json` (frontend), in quotes.
- Only describe what exists today. Planned features go in "Not available yet".
- Any PR that adds or renames a user-facing feature or label updates this guide.

---

## About Loomora
Loomora helps you plan your day, focus on it, and see how it really went. It has five main screens: **Today**, **Week**, **Focus**, **Insights** and **Notes**. **Profile** opens from the avatar button in the header. On a phone the screens are in the bottom bar; on a tablet or computer they are in the side bar.

## Guest mode and accounts
- You can use Loomora without an account ("Try it now"). As a guest, your plan is saved only on this device. If you clear your browser data or lose the device, the plan is gone.
- To keep it safe, tap "Save your plan" or "Create a free account" (Profile). Your guest plan moves into the new account.
- Sign in or sign up with email and password, or with "Sign in with Google" / "Sign up with Google". Either Google button works whether or not you already have an account.
- New email accounts get a confirmation link by email. If it did not arrive, check spam, then tap "Send the confirmation email again" in Profile.
- Forgot your password? On Sign in, tap "Forgot your password?" and follow the email.
- Ask Loomora (this assistant) is for signed-in users.

## Today
- Today shows your to-dos for today, overdue to-dos (marked "Overdue") first, and to-dos with no date.
- **Add a to-do:** tap the + button or "Add a to-do". Type a title and tap "Add". "Due date (optional)" and "Category (optional)" are on the same sheet.
- **More options** in the to-do sheet: "Priority" (Low, Normal, High), "Notes", "Repeat" (None, Daily, Weekly with "Repeat on" days; a repeating to-do needs a due date) and "Remind me".
- **Check off:** tap the circle next to a to-do. To undo, tap it again.
- **Edit:** tap the to-do to open "Edit to-do".
- **Delete:** delete it from the edit sheet or row. Tap "Undo" right after if it was a mistake.
- **Subtasks:** tap "Add subtask" on a to-do. The row shows how many are done (for example 2/4).
- **Repeating to-dos:** when you check one off, the next one is created for its next date.
- **Unfinished to-dos** stay on Today with an "Overdue" badge until you finish or delete them.
- **Daily intention:** one line at the top: "What do you want to focus on?". It saves by itself.
- **Now and Next:** shows the schedule item happening now and the next one. Tap "Open today's schedule" to see the whole day ("Today's schedule"). Tick a block there to mark it done. "See the full week" opens Week.
- **Today's progress** ring shows how much of today is done.
- **Focus on this** in a to-do's edit sheet opens Focus with that to-do linked.

## Reminders
- Set "Remind me" in a to-do's More options (date and time, in your time zone).
- When it is due, a reminder banner shows in the app with "Done", "Snooze" and "Dismiss".
- Reminders are in-app only: they show while Loomora is open. Phone push notifications are not available yet.

## Week (your schedule)
- Week is your fixed routine that repeats every week: classes, work, workouts.
- **Add:** tap "Add to my schedule" or "Add block". Fill in "Title", "Starts", "Ends", "Repeat on" (pick days) and a category.
- **Views:** "Single day" with a day strip, or "Week overview". On a tablet or computer you see all 7 days as columns.
- **Copy a day:** use "Copy" on a day, pick the days in "Copy to", then "Copy".
- **Edit a repeating item from Today:** Loomora asks "Only today" (change just this day) or "All repeats" (change every week). Delete asks the same.
- Your week starts on the day chosen in Profile → "Display settings" → "Week starts on".

## Streak
- A day counts for your streak when you check off at least one thing that day (a to-do, a subtask or a schedule block).
- The header shows your streak and whether today is "counted" yet. Profile shows "Your streak" and "Longest streak".
- A day with nothing planned does not break the streak; a planned day with nothing checked off does.

## Focus
- **Countdown:** pick 25, 50 or 90 min, or "Custom" (1 to 240 minutes). A countdown runs 4 focus sessions with a 5-minute "Short break" between them and a 15-minute "Long break" after the fourth. Tap "Start focus" / "Start short break" to begin each part.
- **Stopwatch:** counts up. Tap "Lap" to record laps, "Finish" when done.
- Controls: "Start", "Pause", "Resume", "Finish", "End early". "End early" keeps the time you already focused.
- **Link to your plan (optional):** attach the session to a to-do or schedule item so it counts as planned focus.
- The timer keeps running if you change screens or reload the page.
- **Alarm:** "Timer alarm" settings let you pick a sound (Chime, Wood, Bell), the volume and how it plays (Once, Repeat 3×, Until I stop). "Mute timer sound" turns it off. The alarm stops by itself after two minutes.
- **Expand timer** shows a large full-screen timer.
- **History:** tap "History" to see sessions by date, search them, filter by timer mode, and delete a session (with "Undo").
- If a session cannot be saved (for example offline), it is kept on the device and you can tap "Retry save".

## Insights
- Shows how your focus, to-dos and schedule lined up, one week at a time ("Previous week" / "Next week").
- **Weekly recap:** active days and your most active day.
- **Plan vs reality:** to-dos completed vs due, schedule blocks checked vs planned, focus linked to your plan vs unplanned, and focus by timer mode.
- **Completion rhythm:** a chart of what you finished each day.
- If it is empty, check off a to-do, complete a schedule block or finish a Focus session first.

## Notes
- Tap "New note" to write a note on its own or attach it to a schedule block.
- Notes can be pinned, given a color and tags, and searched with "Search notes".

## Profile and settings
- **Display settings:** "Time format" (12-hour or 24-hour) and "Week starts on". Tap "Save settings".
- **Install the app:** adds Loomora to your home screen so it opens like an app, even offline. On iPhone or iPad: in Safari tap Share, then "Add to Home Screen".
- **Help → Send feedback:** tell the team about a problem or an idea. Every message is read.
- **Sign out.**
- **Delete my account:** removes your account, to-dos and schedule for good. It cannot be undone. Google accounts confirm with "Verify with Google" first.

## Offline
- Once loaded or installed, Loomora works offline for viewing your plan. Some things need a connection (for example Focus history and this assistant), and the app says so.
- If the app says the service is down, wait a moment and try again.

## Not available yet
Phone push notifications, Khmer language, quick-add by typing a sentence (for example "Gym 6pm Mon-Fri"), data export, sharing or teams, other color themes, and native iPhone/Android apps. If someone asks for these, say they are not available yet and offer "Send feedback" so the team hears the request.

## When to hand off to Send feedback
Always offer "Send feedback" for: something that looks like a bug, missing or wrong data, sign-in or email problems not solved by the steps above, account deletion problems, and feature requests.

---

## Sample questions (for the pre-launch check)
1. How do I add a to-do for tomorrow?
2. How do I make a to-do repeat every Monday?
3. What's the difference between Today and Week?
4. How do I change only today's class time?
5. How do I copy Monday to Tuesday and Wednesday?
6. Why did my streak reset?
7. How do I set a reminder? Will my phone ring?
8. How do Pomodoro breaks work here?
9. How do I record laps?
10. Where do I see how much I focused this week?
11. What does "Plan vs reality" mean?
12. How do I pin a note?
13. How do I switch to 24-hour time?
14. How do I install Loomora on my iPhone?
15. I used it as a guest. Will I lose my plan if I sign up?
16. I didn't get the confirmation email.
17. How do I delete my account?
18. Can I share my plan with a friend? (not available)
19. Can I use Loomora in Khmer? (not yet)
20. The app shows an error when I save a to-do. (hand off to feedback)
