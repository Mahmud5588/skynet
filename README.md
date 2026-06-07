# SkyNet — Global Aviation Logistics & Management System

A unified aviation backend built for **Unit 26: Data Structures & Algorithms** (Pearson BTEC HND
in Digital Technologies). Every data structure and algorithm is **hand-implemented from scratch** —
no `SplStack`, `SplPriorityQueue`, or library shortcuts — and exposed through a clean, layered web UI.

---

## Running the application

Requires **PHP 8.1+** (developed on 8.4). No Composer, no database.

```bash
php -S localhost:8000 -t public
```

Then open <http://localhost:8000>.

> Windows PowerShell: `php -S localhost:8000 -t public` works identically.

### Dataset

The app runs on **real aviation data** from the open [OpenFlights](https://openflights.org/data.html)
dataset (the canonical source the Kaggle airline/route databases are copied from). The curated CSVs
the app loads live in `/data` and are committed, so the app runs out of the box. To regenerate them
from the raw dumps in `data/raw/`:

```bash
php data/build.php 300        # keep the 300 busiest airports (default)
```

`build.php` keeps the busiest airports, retains the real routes between them, computes great-circle
distances from the real coordinates, derives the schedule fields the route dump doesn't carry
(cost, duration, fuel, departure time), and synthesizes a passenger manifest over the real flights.
The current set is **300 airports · ~6,700 flights · 2,400 passengers**.

---

## What each module demonstrates

| Module (UI page)   | Brief phase | Structures / Algorithms                         | Key complexity        |
|--------------------|-------------|-------------------------------------------------|-----------------------|
| **Network Map**    | —           | Leaflet + OpenStreetMap geographic view of the graph | — |
| **Navigation**     | Phase 1     | Weighted Graph (adjacency list), Dijkstra, Kruskal, Prim | `O((V+E) log V)` |
| **Terminal Ops**   | Phase 2     | Max-Heap (priority queue), FIFO Queue, LIFO Stack | `O(log n)` / `O(1)`  |
| **Bookings**       | Phase 3     | Hash Table (chaining), AVL Tree                 | `O(1)` / `O(log n)`   |
| **Analytics**      | Phase 4     | QuickSort, MergeSort, Knuth-Morris-Pratt        | `O(n log n)` / `O(n+m)` |
| **Contingency**    | Phase 5     | Recursive Backtracking (DFS path enumeration)   | `O(V!)` worst case    |

---

## Architecture

The codebase is deliberately layered so the **UI never touches a data structure directly** — it talks
to a *service*, which is the only layer that knows which structure backs each feature (this is the
encapsulation / information-hiding requirement, M3/D2/D4).

```
public/index.php          Front controller + PSR-4 autoloader + route table
└── src/
    ├── Core/             Router, Request, View, Session   (framework plumbing)
    ├── DataStructures/   Graph, MaxHeap, LinkedQueue, ArrayStack,
    │                     AVLTree, HashTable, UnionFind     (the ADTs)
    ├── Algorithms/       Dijkstra, Kruskal, Prim, Sorter, KMP, Backtracker
    ├── Models/           Airport, Flight, Passenger        (immutable domain objects)
    ├── Services/         DataStore + one service per phase  (encapsulation boundary)
    └── Controllers/      One controller per UI section      (HTTP → service → view)
views/                    Server-rendered templates
DOCUMENTATION.md          The written deliverable (ADT specs, Big-O, evaluation)
```

**Request flow:** `index.php` → `Router` → `Controller` → `Service` → `DataStructure/Algorithm` → `View`.

### Why these implementation choices

- **Adjacency list, not a matrix** — the flight network is sparse, so `O(V+E)` space beats `O(V²)`.
- **Linked-list queue, not a re-indexed array** — keeps `dequeue` at true `O(1)`.
- **AVL over a plain BST** — guarantees `O(log n)` even when prices are inserted in sorted order.
- **Hash table with auto-rehash** — keeps the load factor < 0.75 so lookups stay near `O(1)`.
- **Union-Find with path compression + union by rank** — near-constant cycle checks for Kruskal.

### State

The operational structures (check-in heap, boarding queue, cargo stack) are **stateful across requests**
— their objects are serialized into the PHP session, so the UI behaves like a live terminal. All other
structures are read-mostly and rebuilt per request from `DataStore` (the single source of seed data).

---

## Try these

- **Network Map:** open the map and click the biggest dots — the busiest hubs (ATL, ORD, LHR …).
- **Navigation:** `LHR → ATL` optimised by *cost*; Kruskal and Prim report the same backup-network
  total — agreeing, as MST theory predicts for a connected graph.
- **Terminal Ops:** check in an *Economy* passenger, then a *Platinum* one, and *Serve next* — the
  Platinum passenger is served first despite arriving later (priority over arrival order).
- **Bookings:** look up `SKN00010`; query a price band like `200–350`.
- **Analytics:** sort by *departure time* across all ~6,700 flights and compare QuickSort vs MergeSort
  counters; search a common surname like `Umarov`.
- **Contingency:** route between two hubs with a busy hub blocked — backtracking finds alternatives
  (capped on this dense network) while Dijkstra picks the single best.

See `DOCUMENTATION.md` for the formal ADT specifications, full asymptotic analysis, encapsulation
discussion and edge-case evaluation.
