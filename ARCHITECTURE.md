# Request Atlas: Technical Architecture

This document explains how Atlas captures your application's lifecycle and how it maintains its ultra-low performance footprint.

---

## 1. The Observation Philosophy
Atlas follows a **"Passive Observer"** pattern. It hooks into Laravel's internal events (`QueryExecuted`, `RouteMatched`, etc.) and records them in a central `AtlasCollector`.

### Hierarchy via LIFO Stack
The most important technical feature is the `ContextManager`. It maintains a stack of active nodes.
- When an operation starts (e.g., a Controller), it is **pushed** to the stack.
- Any events that happen next (e.g., a DB query) look at the top of the stack to find their **Parent ID**.
- This creates the deep nesting you see in the UI, allowing you to trace a query back to its origin.

---

## 2. Scalability & Production Safety

### Cursor Pagination
Standard pagination (`OFFSET`) slows down as your database grows. Atlas uses **Cursor Pagination**, which uses the database index to jump directly to the next set of traces based on the timestamp. This makes the UI snappy even with millions of records.

### Data Scrubbing & Masking
Before a trace is saved, the `DataScrubber` recursively scans all payloads. It masks keys like `password` or `_token` with `********`. This is a hard invariant: **Security over Visibility.**

---

## 3. Data Preparation Layer

### The `ViewDataFactory`
Atlas separates data storage from data presentation. The `ViewDataFactory` is responsible for:
- **Fingerprinting**: Generating unique IDs for SQL queries to detect N+1 patterns.
- **Categorization**: Grouping hundreds of framework nodes into the 12 "Story" steps.
- **Delta Calculation**: Computing the performance gap for the comparison dashboard.

---

## 4. Visualization Tech
- **Terminal**: Uses Symfony Console formatting with custom `<fg=...>` tags for color-coded trees.
- **Web UI**: A "build-less" stack using **Tailwind CDN** and **Alpine.js**. This ensures the package is zero-dependency and easy to maintain.