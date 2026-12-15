# Class Diagram — Aplikasi Reservasi Hotel (HotelKu)

Dokumen ini memvisualisasikan seluruh arsitektur kelas PHP OOP pada aplikasi **HotelKu** (pola MVC Modular dengan PSR-4 namespace `App\`), mencakup **Core, Contracts, Exceptions, Models, Services, dan Controllers**.

> **Catatan Status Modul:** Seluruh class Core, Auth, Dashboard, Staff, Tamu, Reservasi, Pricing, Export, Email Simulation, dan REST API sudah terimplementasi di `main`. Class `RoomType` / `RoomTypeController` berada pada branch `feat/room-types` (Anggota 2) dan `Room` / `RoomController` sedang dalam penyelesaian oleh Anggota 2.

---

## 1. Class Diagram — Core, Contracts, Exceptions & Models

```mermaid
classDiagram
    direction TB

    class Database {
        -static ?Database $instance
        -PDO $pdo
        -array $config
        -__construct(array $config)
        +static getInstance(array $config) Database
        +getConnection() PDO
        +query(string $sql, array $params) PDOStatement
        +lastInsertId() string
        +beginTransaction() void
        +commit() void
        +rollback() void
    }

    class Config {
        -static ?array $cache
        +static load() array
    }

    class Session {
        -static bool $started
        +static start() void
        +static get(string $key, mixed $default) mixed
        +static set(string $key, mixed $value) void
        +static remove(string $key) void
        +static has(string $key) bool
        +static destroy() void
        +static setFlash(string $type, string $message) void
        +static getFlash() ?array
        +static isLoggedIn() bool
        +static user(string $key) mixed
    }

    class Router {
        -array $routes
        -string $baseUrl
        +__construct(string $baseUrl)
        +get(string $path, string $controller, string $method) self
        +post(string $path, string $controller, string $method) self
        +dispatch() void
    }

    class Validator {
        -array $errors
        +static sanitize(string $input) string
        +required(string $field, mixed $value, string $label) self
        +minLength(string $field, mixed $value, int $min, string $label) self
        +maxLength(string $field, mixed $value, int $max, string $label) self
        +email(string $field, mixed $value, string $label) self
        +numeric(string $field, mixed $value, string $label) self
        +dateAfter(string $field, string $dateA, string $dateB, string $label) self
        +file(string $field, array $file, array $allowedTypes, int $maxSize) self
        +passes() bool
        +fails() bool
        +firstError() ?string
    }

    class Paginator {
        -int $totalItems
        -int $perPage
        -int $currentPage
        -int $totalPages
        -int $offset
        +__construct(int $totalItems, int $perPage, int $currentPage)
        +getTotalItems() int
        +getPerPage() int
        +getCurrentPage() int
        +getTotalPages() int
        +getOffset() int
        +hasPreviousPage() bool
        +hasNextPage() bool
        +getPageRange(int $range) array
    }

    class AppException {
        -string $context
        +__construct(string $message, string $context, int $code)
        +getContext() string
        +__toString() string
    }

    class BaseModel {
        <<abstract>>
        #Database $db
        #string $table
        #string $primaryKey
        #array $fillable
        +__construct()
        +validate(array $data)* bool
        +getSummary(array $data)* string
        +findAll(string $orderBy, string $direction) array
        +findById(int $id) ?array
        +findOneBy(string $column, mixed $value) ?array
        +create(array $data) int
        +update(int $id, array $data) bool
        +delete(int $id) bool
        +count(string $condition, array $params) int
        +paginate(int $limit, int $offset) array
    }

    class User {
        #string $table = "users"
        -array $allowedRoles
        +validate(array $data) bool
        +getSummary(array $data) string
        +authenticate(string $username, string $password) ?array
        +register(array $data) int
        +updateProfile(int $id, string $fullName) bool
        +changePassword(int $id, string $current, string $new) bool
        +searchPaginate(...) array
        +updateStaff(int $id, array $data, int $currentUserId) bool
        +deleteStaff(int $id, int $currentUserId) bool
    }

    class Guest {
        #string $table = "guests"
        +validate(array $data) bool
        +getSummary(array $data) string
        +createGuest(array $data) int
        +updateGuest(int $id, array $data) bool
        +deleteGuest(int $id) bool
        +searchPaginate(...) array
        +getReservationHistory(int $guestId) array
        +getStats(int $guestId) array
    }

    class Reservation {
        #string $table = "reservations"
        -PricingService $pricing
        +validate(array $data) bool
        +getSummary(array $data) string
        +book(array $data, int $userId) int
        +updateReservation(int $id, array $data) bool
        +deleteReservation(int $id) bool
        +confirm(int $id) bool
        +checkIn(int $id) bool
        +checkOut(int $id) bool
        +cancel(int $id) bool
        +isRoomAvailable(...) bool
        +quote(int $roomId, string $in, string $out) array
    }

    class EmailLog {
        #string $table = "email_logs"
        -array $allowedTypes
        +validate(array $data) bool
        +getSummary(array $data) string
        +searchPaginate(...) array
        +getByReservation(int $reservationId) array
    }

    class RoomType {
        #string $table = "room_types"
        +validate(array $data) bool
        +getSummary(array $data) string
        +createRoomType(array $data) int
        +updateRoomType(int $id, array $data) bool
        +deleteRoomType(int $id) bool
    }

    class Room {
        #string $table = "rooms"
        +validate(array $data) bool
        +getSummary(array $data) string
    }

    BaseModel --> Database : uses
    BaseModel ..> Config : loads
    BaseModel ..> AppException : throws
    User --|> BaseModel : extends
    Guest --|> BaseModel : extends
    Reservation --|> BaseModel : extends
    EmailLog --|> BaseModel : extends
    RoomType --|> BaseModel : extends
    Room --|> BaseModel : extends
    User ..> Validator : uses
    Guest ..> Validator : uses
    Reservation ..> Validator : uses
```

---

## 2. Class Diagram — Services, Polymorphism Tarif & Export Interface

```mermaid
classDiagram
    direction TB

    class ExportableInterface {
        <<interface>>
        +export(array $data, string $filename) mixed
        +getFormat() string
    }

    class PdfExporter {
        -string $viewFile
        +__construct(?string $viewFile)
        +export(array $data, string $filename) mixed
        +getFormat() string
    }

    class CsvExporter {
        +export(array $data, string $filename) mixed
        +getFormat() string
        -safeCell(mixed $value) string
    }

    class RoomRate {
        <<abstract>>
        #string $label
        #float $multiplier
        +__construct(string $label, float $multiplier)
        +appliesTo(DateTimeInterface $night)* bool
        +calculate(float $basePrice)* float
        +getLabel() string
        +getMultiplier() float
        +static forNight(DateTimeInterface $night) self
    }

    class WeekdayRate {
        +__construct()
        +appliesTo(DateTimeInterface $night) bool
        +calculate(float $basePrice) float
    }

    class WeekendRate {
        +__construct()
        +appliesTo(DateTimeInterface $night) bool
        +calculate(float $basePrice) float
    }

    class PricingService {
        +const TAX_RATE = 0.11
        +calculateStay(float $basePrice, string $in, string $out) array
        +explainStay(string $in, string $out, float $subtotal) array
    }

    class DashboardService {
        -Database $db
        +__construct(Database $db)
        +getSummaryStats() array
        +getRoomStatusChartData(array $stats) array
        +getMonthlyTrend(int $months) array
        +getRecentReservations(int $limit) array
        +getTodayCheckIns() array
        +getNotifications() array
    }

    class EmailSimulationService {
        -EmailLog $emailLog
        -string $hotelName
        +__construct(EmailLog $emailLog, string $hotelName)
        +sendConfirmation(array $reservation) ?int
        +sendCancellation(array $reservation) ?int
    }

    class Text {
        +static e(mixed $value) string
        +static plain(mixed $value) string
        +static rupiah(mixed $amount) string
    }

    PdfExporter ..|> ExportableInterface : implements
    CsvExporter ..|> ExportableInterface : implements
    WeekdayRate --|> RoomRate : extends
    WeekendRate --|> RoomRate : extends
    PricingService --> RoomRate : uses polymorphically
    CsvExporter ..> Text : uses
    EmailSimulationService ..> Text : uses
```

---

## 3. Class Diagram — Controllers (MVC Layer)

```mermaid
classDiagram
    direction TB

    class BaseController {
        <<abstract>>
        #string $baseUrl
        #array $config
        +__construct()
        #view(string $view, array $data) void
        #redirect(string $path) void
        #requireLogin() void
        #requireRole(string|array $roles) void
        #json(mixed $data, int $statusCode) void
        #input(string $key, mixed $default) mixed
        #queryParam(string $key, mixed $default) mixed
    }

    class AuthController {
        -User $userModel
        +loginForm() void
        +login() void
        +logout() void
        +profile() void
        +updateProfile() void
        +changePassword() void
    }

    class DashboardController {
        -DashboardService $dashboardService
        +index() void
        +notifications() void
    }

    class UserController {
        -User $userModel
        +index() void
        +create() void
        +store() void
        +edit(int|string $id) void
        +update(int|string $id) void
        +detail(int|string $id) void
        +destroy(int|string $id) void
    }

    class GuestController {
        -Guest $guestModel
        +index() void
        +create() void
        +store() void
        +edit(int|string $id) void
        +update(int|string $id) void
        +detail(int|string $id) void
        +destroy(int|string $id) void
    }

    class ReservationController {
        -Reservation $reservationModel
        -Guest $guestModel
        -EmailLog $emailLogModel
        -EmailSimulationService $mailer
        +index() void
        +create() void
        +store() void
        +edit(int|string $id) void
        +update(int|string $id) void
        +detail(int|string $id) void
        +destroy(int|string $id) void
        +confirm(int|string $id) void
        +checkIn(int|string $id) void
        +checkOut(int|string $id) void
        +cancel(int|string $id) void
        +invoice(int|string $id) void
        +exportCsv() void
        +emailLogs() void
    }

    class ApiController {
        -Reservation $reservationModel
        +rooms() void
        +reservationByCode(string $code) void
        +quote() void
    }

    class RoomTypeController {
        -RoomType $roomTypeModel
        +index() void
        +create() void
        +store() void
        +edit(int|string $id) void
        +update(int|string $id) void
        +detail(int|string $id) void
        +destroy(int|string $id) void
    }

    class RoomController {
        -Room $roomModel
        +index() void
        +create() void
        +store() void
        +edit(int|string $id) void
        +update(int|string $id) void
        +detail(int|string $id) void
        +destroy(int|string $id) void
    }

    AuthController --|> BaseController : extends
    DashboardController --|> BaseController : extends
    UserController --|> BaseController : extends
    GuestController --|> BaseController : extends
    ReservationController --|> BaseController : extends
    ApiController --|> BaseController : extends
    RoomTypeController --|> BaseController : extends
    RoomController --|> BaseController : extends
```

---

## 4. Pemetaan Penerapan Konsep OOP Wajib (Checklist Penilaian 30%)

| Konsep OOP | Syarat Minimum | Bukti Implementasi di Kode |
|---|---|---|
| **Class & Object** | `≥ 8 class` | **29+ class** nyata (`Core`, `Contracts`, `Exceptions`, `Models`, `Services`, `Controllers`) |
| **Encapsulation** | Wajib | Properti `private`/`protected` + getter/helper terkontrol pada `Database`, `BaseModel`, `Paginator`, `RoomRate`, `DashboardService`, dll. |
| **Inheritance** | Min. `2` | 3 hierarki utama: `BaseModel` → (`User`, `Guest`, `Reservation`, `EmailLog`, `RoomType`, `Room`), `BaseController` → 8 Controller, `RoomRate` → (`WeekdayRate`, `WeekendRate`), serta `AppException extends Exception` |
| **Polymorphism** | Method overriding | Override `validate()` & `getSummary()` di setiap child `BaseModel`; override `calculate()` & `appliesTo()` di `WeekdayRate` vs `WeekendRate`; `export()` di `PdfExporter` vs `CsvExporter` |
| **Abstraction** | Interface / abstract class | `abstract class BaseModel`, `abstract class BaseController`, `abstract class RoomRate`, dan `interface ExportableInterface` |
| **Constructor** | Wajib | `__construct()` untuk inisialisasi PDO, dependency injection (`DashboardService`, `EmailSimulationService`), konfigurasi & guard RBAC |
| **Static Method** | Min. `1` | `Database::getInstance()`, `Config::load()`, `Session::start/get/set/flash()`, `Validator::sanitize()`, `RoomRate::forNight()`, `Text::e/plain/rupiah()` |
| **Namespace** | Disarankan | Namespace PSR-4 (`App\Core`, `App\Models`, `App\Controllers`, `App\Services`, `App\Contracts`, `App\Exceptions`) dengan autoloader `spl_autoload_register` di `public/index.php` |
| **Exception Handling** | Min. `try-catch` | `PDOException` di `Database` & `DashboardService`, serta custom `AppException` ditangkap lewat `try-catch` di semua Controller & transaksi `Reservation::book()` |
