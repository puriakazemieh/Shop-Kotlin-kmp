# Keyboard navigation announcements · 2026-12-30

Before the fix, Tab 2 returned null instead of خانه at 1200 px. See [reader baseline](../AUDIT-P10-ORCA/summary.md).
Compose now reports focus to a web bridge. The canvas owns the selected semantics button while focused, with a polite status announcement in the same shadow root.

- Gradle offline compileKotlinJs, compileProductionExecutableKotlinJs and compileKotlinJvm succeeded (184, 268 and 263 tasks). Served the production IR with webpack minimization disabled and the latest bootstrap at localhost:18773.
- Run `QA_PORT=18773 CHROME_CHANNEL=chrome node docs/evidence/AUDIT-P10-NAV-A11Y/key-test.cjs`. Both 1200 and 390 px passed including reverse selection, Enter and native search input. See [Chrome](chrome.txt).
- Repeat the isolated Linux Chromium/Orca baseline with a fresh window, Ctrl+Shift+R, wait for the guest home, then Tab four times, Shift+Tab and Return at 1.5 s intervals. [AT-SPI events and Orca speech](orca.txt) show home, search, profile and search again at wide and narrow window sizes. The first Tab enters the canvas. Openbox limits narrow width to about 508 px.
- This verifies emitted speech and accessibility focus. No subjective pronunciation grade, platform-specific VoiceOver, TalkBack or NVDA result, or full WCAG claim. Matching uses localized button text, so recheck if duplicate names are introduced.
