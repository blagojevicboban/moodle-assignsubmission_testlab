# Changelog

## 1.0.0 (2026-12-30)

- Stable release (MATURITY_STABLE).
- Preset selector in assignment settings: pick any of the 39 built-in TestLab exercises from a localized dropdown instead of typing the preset ID.
- Added PHPUnit tests for submission saving, summary counting, copying, removal, instance deletion and preset options.
- Requires `filter_testlab` 1.1.0 (`2026123000`).

## 0.1.0 (2026-12-15)

- First release: TestLab as an assignment submission type. Students write tests, design test cases or complete a QA document directly in the assignment.
- The teacher opens every submission in the Moodle grader next to the rubric and the feedback.
- Settings of the assignment: pick a preset or give a custom JSON scenario, and allow or forbid the Check button.
- Backup and restore, the Privacy API (export and deletion), copy of a submission, remove and delete of an assignment.
- Strings in English, Serbian Latin and Serbian Cyrillic.
- Requires filter_testlab 2026121202.
