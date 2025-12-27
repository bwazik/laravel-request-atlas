# Request Atlas — Contributor & AI Guide

This document defines the rules and mental model for developing or extending Request Atlas.

---

## 🧠 Core Mental Model

1. **Hierarchy is King**: Do not add flat events. Always use the `ContextManager` to maintain the parent-child tree.
2. **Precision via Offsets**: Every node records a `startOffset` in microseconds relative to the trace start. This ensures the timeline remains perfectly aligned regardless of system clock drifts.
3. **The 0.001ms Convention**: For instant events, we use a duration of `0.001ms` so the UI can distinguish them from unfinished nodes and display them as `< 0.01ms`.

---

## 🛡 Invariants

- **Zero Build Step**: The Web UI must remain "build-less". Do not introduce NPM or Vite.
- **Smart Disable**: Atlas must remain dormant in production unless `ATLAS_ENABLED=true` is found.
- **Database Consistency**: Use the `ignore.n_plus_one` configuration to exclude system tables (sessions, migrations) from detection logic consistently across both the Storage Driver and the View Factory.

---

## 🚀 Key Extension Points

### Adding an IDE
Update `src/Support/IDESupport.php`. Add your editor's name and URI scheme to the array. The UI will automatically pick it up and show it in the dropdown.

### Customizing the Story
The steps shown in the "Story View" are managed by `ViewDataFactory::getLifecycleData`. You can add new phases here by mapping specific `node->type` groups to a human-readable title.

---

## 🔍 Debugging
Use `php artisan atlas:export {id}` to see the raw JSON tree. If queries are appearing at the root instead of under a controller, your `ContextManager` stack is likely out of sync.
