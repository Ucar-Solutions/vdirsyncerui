# Accessibility

Target: WCAG 2.2 level AA for the personal settings page of vdirsyncer UI.

## Implemented
- Everything is operable with the keyboard: Tab, Enter/Space, Escape (closes the confirmation dialog). Ctrl/Cmd+Enter submits the form you are in.
- Visible focus (`:focus-visible`), touch targets of at least 44×44 px for icon buttons.
- Delete actions are real buttons with a name that includes the resource or pair.
- Confirmation dialogs use `<dialog>`: modal, labelled, focus starts on "Cancel" and returns to the trigger.
- Visible labels, `required`/`aria-required`, errors beside the field (`aria-invalid`, `aria-describedby`).
- Status messages via `role="status"` / `role="alert"`; they contain icon, label ("Success"/"Error") and text, never colour alone.
- Errors are explained in two levels; raw technical details are in a collapsible section.
- Personal settings (font size, reduced animations, high contrast) are stored in `localStorage`; reduced motion follows the system setting by default.

## Not covered (yet)
- There is no sync overview or log viewer, because sync results are not stored.

## Manual test checklist (before each release)
1. Keyboard only: add a resource, add a pair, delete both. Focus is always visible; no keyboard traps; focus returns after the dialog.
2. VoiceOver (macOS) and NVDA (Windows): status and error messages are announced, delete buttons name their target, errors are read with the field.
3. Light and dark theme: text contrast ≥ 4.5:1, UI components ≥ 3:1.
4. Zoom 200 %, font size 130 %, high contrast, reduced motion.
5. Run axe DevTools, Lighthouse and WAVE on the personal settings page.
