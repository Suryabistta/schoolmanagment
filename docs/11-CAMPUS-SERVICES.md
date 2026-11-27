# Campus services: library, transport, hostel and gate pass

Four smaller modules for the services around the classroom: lending library books, the school bus, boarding, and letting students leave the campus during the day. They build on the school management foundation (docs/05-SCHOOL-MANAGEMENT.md): every record points at a `students` row, and teachers' access goes through the Roster. Money is stored as decimal rupees in these tables and always shown with `App\Services\Fees\Money::rupees()` ("रु 1,25,000.00"); the monthly bus and hostel charges reach parents through the fees module (docs/08-FEES.md).

## Modules
| Key | Covers | Depends on | Admin pages (sidebar group "Campus services") |
|---|---|---|---|
| `library` | Book catalogue, lending, returns and late fines | `students` | Library |
| `transport` | Vehicles, routes, stops and fares, students on the bus | `students` | Transport |
| `hostel` | Buildings, rooms and beds, students living in | `students` | Hostel |
| `outpass` | Gate passes: issue, slip, leaving and coming back | `students` | Gate Pass |

All four are normal plan modules in `config/modules.php`. Routes live in `routes/admin/library.php`, `transport.php`, `hostel.php` and `outpass.php`, each behind `module:{key}`; when a module is off its pages return 404 and drop out of the menu.

## Data model
Every table has `school_id` and uses `BelongsToSchool`, so queries stay inside the current school.

```
books               accession_no (unique per school), title, author, publisher, isbn, category, rack_no,
                    total_copies, available_copies, price
book_issues         book_id, student_id | staff_id, issued_at, due_at, returned_at, fine_amount,
                    status (issued|returned), notes
vehicles            bus_no (unique per school), model, capacity, driver/helper name and phone,
                    status (active|maintenance|inactive)
transport_routes    name, vehicle_id (nullable), start_point, end_point, description
pickup_points       transport_route_id, stop_name, pickup_time, drop_time, monthly_fare
student_transports  student_id, transport_route_id, pickup_point_id, academic_year_id,
                    status (active|discontinued)          unique (school, student, year)
hostel_buildings    name, type (boys|girls|co-ed), warden_name, warden_phone, address
hostel_rooms        hostel_building_id, room_no (unique per building), room_type, total_beds, monthly_fee
bed_allocations     hostel_room_id, student_id, academic_year_id, bed_no, allocated_at, vacated_at,
                    status (allocated|vacated)
student_outpasses   student_id, pass_type (day_outpass|homepass|medical|emergency), reason,
                    departure_at, expected_return_at, actual_return_at, guardian_name, guardian_phone,
                    approved_by → users, status (approved|departed|returned), notes
```

Nothing is deleted to record a change of state: a bus assignment becomes `discontinued`, a bed `vacated`, a pass `returned`, a loan `returned`. That keeps the history for reports, fees and the parent app.

## Roles
| | School admin | Teacher | Accountant | Editor |
|---|---|---|---|---|
| Library (`manage-library`) | ✓ | ✓ (any student, so a teacher can run the library) | | |
| Transport (`manage-transport`) | ✓ | | | |
| Hostel (`manage-hostel`) | ✓ | | | |
| Gate pass (`manage-outpass`) | all students | students of their own sections (Roster) | | |

Gates are defined in `AppServiceProvider` and need an active user. A teacher who opens, departs, returns or prints a pass for another section's student gets 403.

## Choosing a student
The four forms use the searchable student picker (`<x-admin.student-picker for="library|transport|hostel|outpass">`, see docs/05-SCHOOL-MANAGEMENT.md "Finding students in forms"): type part of a name, an admission number or (school admins) a guardian's phone and pick from the list. The gate pass picker offers a teacher only their own students. Every form still validates the posted id with a school-scoped `exists` rule (and the gate pass checks the Roster again), so an id from another school or a deleted student is refused.

## Library
- **Catalogue.** Library → Add book. `available_copies` starts at `total_copies`; changing the total later moves the available count by the same difference. A book with copies still lent out cannot be removed.
- **Issuing.** Library → Circulation → Issue book: pick an available book, a student or a staff member, the issue date and the due date (default 14 days). The available count drops by one.
- **Returning.** "Return" on the loan. When it comes back after the due date, the fine is days late × the per-day fine in Fees → Settings (`fees_library_fine_per_day`, default रु 5). With the fees module on, a student's fine is added to their fees as a one-off charge, so it shows in their dues and is collected at the counter.
- **Overdue.** The Library page counts loans past their due date; Circulation can list only overdue loans.

## Transport
- **Fleet.** Transport → Add vehicle (bus number, capacity, driver and helper contacts, status). Removing a vehicle leaves its routes running without a bus until another is assigned.
- **Routes and stops.** Transport → Routes: each route has a start, an end, an optional bus and its stops, each with pickup and drop times and a **monthly fare**. A route or stop that students still use cannot be deleted.
- **Students on the bus.** Transport → Student subscriptions: pick the student, the route and a stop on that route (a stop from another route is refused). A student has one assignment per academic year; assigning again moves them. "Remove" marks the assignment `discontinued`. The list shows current riders and can be searched by student name or admission number and filtered by route.
- **Fees.** Monthly invoice generation adds the stop's fare on a "Transport" fee head for every month the student rode the bus.

## Hostel
- **Buildings and rooms.** Hostel → Add hostel (type, warden contact), then its rooms with the number of beds and the **monthly fee**. A building or room with students living in it cannot be deleted.
- **Allocating a bed.** Hostel → Bed allocations → Allocate bed: pick the student, the building and room, the bed number and the date. It is refused when the room is full, when the student already has a bed (vacate that one first) or when someone already sleeps in that bed.
- **Leaving.** "Vacate bed" keeps the row as `vacated` with the date; the same bed can be vacated again by later students.
- **List.** Bed allocations shows the students living in now by default; it can show those who left or everyone, filter by hostel and search by name or admission number.
- **Fees.** Monthly invoice generation adds the room's fee on a "Hostel" fee head for every month a bed was held.

## Gate pass
- **Issuing.** Gate Pass → Issue pass: the student, the type (day outpass, home pass, medical, emergency), the reason, when they leave and are expected back, and who collects them. A pass issued by staff is approved at once (`approved_by` is the issuer).
- **At the gate.** "Departed" when the student leaves, "Returned" when they are back (time recorded). The printable slip carries the pass details for the guard. The Gate Pass page counts passes, students currently out and returns today, and can be searched by student and filtered by status.
- **In the app.** Teachers and admins at the gate use `GET /api/v1/portal/gate` (passes leaving today or still out, overdue ones flagged) and `POST /api/v1/portal/gate/{outpass}` with `to=departed|returned`; a pass only moves forward (approved → departed → returned).

## Parent app
Parents see their child's bus, stop and driver (`/portal/transport`), borrowed books and fines (`/portal/library`), bed and warden (`/portal/hostel`) and gate passes (`/portal/outpasses`). See docs/04-API.md.

## Tests
`tests/Feature/Library/LibraryTest.php`, `tests/Feature/Transport/TransportTest.php` and `ManageTransportTest.php`, `tests/Feature/Hostel/HostelTest.php`, and `tests/Feature/Outpass/OutpassTest.php`, `OutpassScopeTest.php` and `PortalGateTest.php` cover module gating, the forms and their school-scoped validation, the bed and bus rules, the lists' filters, Roster scoping of gate passes and the gate API. The student picker's search is covered in `tests/Feature/SchoolManagement/StudentSearchTest.php`, the parent app endpoints in `tests/Feature/Api/PortalTransportLibraryTest.php`.

## Not built yet
- Lost or damaged books, and reserving a book that is out.
- Bus attendance and live bus location.
- Hostel attendance, mess and visitor log.
- Gate passes requested by parents from the app (passes are issued by staff only).
