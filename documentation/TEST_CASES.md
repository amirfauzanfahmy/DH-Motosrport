# System Acceptance Test Cases

Use the **Actual result** and **Status** columns during XAMPP and InfinityFree acceptance testing. The build-time static results are recorded in `BUILD_VALIDATION.md`.

| ID | Module | Preconditions | Test steps | Expected result | Actual result | Status |
|---|---|---|---|---|---|---|
| PUB-01 | Homepage | Application and database available | Open the homepage | Hero, navigation and three-field search load without horizontal overflow | | |
| PUB-02 | Required search fields | Homepage open | Submit without location or service | Browser/server validation requests Location and Service; Priority has a valid default | | |
| PUB-03 | Public search scope | Homepage open | Inspect the public search form | Only Location, Service and Priority are required; vehicle data is not requested | | |
| PUB-04 | Current location | Browser grants permission | Select Use current location | Coordinates are captured and useful feedback appears | | |
| PUB-05 | Location denial | Browser denies permission | Select Use current location and deny | A clear message appears and manual location entry remains usable | | |
| PUB-06 | Malaysia live search | Restricted Places API key configured | Search `Kuala Selangor` + a service + priority | Operational Google workshop/repair listings are requested for the Malaysian location | | |
| PUB-07 | API not configured | API key remains placeholder | Submit a search | A setup notice appears without a fatal error or exposed secret | | |
| PUB-08 | API/network failure | Simulate unavailable API | Submit a search | Friendly error state appears; no stack trace or API key is shown | | |
| PUB-09 | Result integrity | Live results returned | Review cards and select Open in Google Maps | Name/address/rating use provider data and the matching Maps listing opens | | |
| PUB-10 | Google attribution | Live results visible | Inspect results/details/comparison | Required Google attribution remains visible | | |
| PUB-11 | Result controls | Multiple results visible | Change sorting, filters and compare selections | Values are preserved and controls remain usable by keyboard | | |
| PUB-12 | No results | Search an unlikely combination | Submit search | Helpful no-result guidance appears | | |
| PUB-13 | Mobile filters | 360px–390px viewport | Open search results and filters | Filters can be expanded/collapsed and do not block results | | |
| CMP-01 | Comparison | Search results visible | Select up to three workshops and open comparison | Selected live workshops are compared without invented price/availability data | | |
| CMP-02 | Comparison limit | Three selected | Attempt to select a fourth | UI prevents more than three and provides feedback | | |
| AUTH-01 | Registration | Email not registered | Enter valid details and register | Customer account is created and intended appointment path is restored when applicable | | |
| AUTH-02 | Registration validation | Existing account exists | Register with the same email | Safe validation message appears and entered non-password values remain | | |
| AUTH-03 | Login | Active customer exists | Login with valid credentials | Customer dashboard or safe intended customer path opens | | |
| AUTH-04 | Invalid login | Login page open | Enter incorrect credentials repeatedly | Generic error appears; no account existence/password detail is exposed | | |
| AUTH-05 | Role protection | Logged in as customer | Open `/admin/dashboard.php` | Customer is redirected safely with an access message | | |
| AUTH-06 | Admin role flow | Logged in as administrator | Open a customer-only appointment URL | Administrator is redirected to the admin area instead of entering customer workflow | | |
| AUTH-07 | Logout | Logged in | Submit Logout | POST action ends the session and returns to public area | | |
| VEH-01 | Listed vehicle | Customer logged in | Add listed make/model, plate and year | Vehicle saves and appears in My Vehicles | | |
| VEH-02 | Other make | Customer logged in | Select Make `Other`, enter custom make/model and save | Manual fields become visible/required and values store in `custom_make`/`custom_model` | | |
| VEH-03 | Other model | Listed make selected | Select `Other — enter model manually`, enter model and save | Listed make and custom model save/display correctly | | |
| VEH-04 | Validation retention | Vehicle form open | Submit one invalid field | Validation message appears and valid entered values remain | | |
| VEH-05 | Vehicle ownership | Another customer's vehicle ID known | Change edit URL to that ID | Record is not exposed | | |
| LIVE-01 | Guest appointment | Guest viewing live result | Select Request appointment | Login/register prompt appears and selected workshop/service path is preserved | | |
| LIVE-02 | External request | Customer and vehicle exist | Enter preferred date/time/problem and submit | Pending request stores the Google place ID and customer request data | | |
| LIVE-03 | Confirmation wording | External request submitted | View confirmation/status | UI states that the independent workshop must confirm the request | | |
| LIVE-04 | Customer request status | Request exists | Open Workshop Requests | Current status and administrator remarks are visible | | |
| LIVE-05 | Customer cancellation | Pending request exists | Cancel request | Status becomes Cancelled after valid CSRF-protected POST | | |
| LIVE-06 | Administrator request | Admin logged in | Mark request Contacted/Confirmed and add remarks | Status/remarks update and are visible to customer | | |
| BOOK-01 | Internal booking | Customer, vehicle and database workshop slot exist | Select workshop/service/vehicle/date/time and submit | Pending booking and initial status log are created | | |
| BOOK-02 | Dynamic services | Internal booking form open | Change workshop | Active services load, selected price range is announced and no unsafe HTML is used | | |
| BOOK-03 | Dynamic slots | Internal booking form open | Choose date | Available times load and previous valid selection is restored after validation failure | | |
| BOOK-04 | Capacity | Slot is full | Submit booking | Server rejects unavailable slot | | |
| BOOK-05 | Concurrent capacity | One place remains | Submit two requests nearly together | Transaction lock permits only capacity-compliant booking(s) | | |
| BOOK-06 | Customer cancel | Pending/Approved booking exists | Cancel booking | Status becomes Cancelled and history is recorded | | |
| BOOK-07 | Administrator update | Booking exists | Approve/reschedule/update workflow | Valid slot/status changes and history are saved | | |
| PAY-01 | Demo payment | Eligible booking has no payment | Select method and submit | Demo paid record and receipt are generated | | |
| PAY-02 | Card field | Payment form open | Switch between Card and another method | Last-four field is shown/required only for Card | | |
| PAY-03 | Duplicate submission | Payment form valid | Double-click submit | Second submission is prevented | | |
| PAY-04 | Receipt ownership | Customer logged in | Open another customer's receipt ID | Receipt is not exposed | | |
| PAY-05 | Print receipt | Own paid receipt exists | Select Print or save as PDF | Browser print view hides navigation and non-print actions | | |
| REV-01 | Eligibility | Booking not completed | Open Reviews | Ineligible booking is not offered for review | | |
| REV-02 | Review submission | Completed unreviewed booking exists | Submit valid ratings/title/comment | Pending review is created once | | |
| REV-03 | Review XSS | Review form open | Submit HTML/script text | Content is stored/displayed as escaped text | | |
| REV-04 | Moderation | Pending review exists | Admin approves/rejects/returns to pending | Status updates and only approved review affects public rating | | |
| SUB-01 | Subscription | Customer logged in | Activate demonstration plan | Previous active plan is cancelled and selected plan becomes Active | | |
| SUB-02 | Subscription cancellation | Active plan exists | Cancel plan | Status becomes Cancelled | | |
| ADM-01 | Dashboard | Admin logged in | Open dashboard | Pending requests/bookings/reviews and recent activity are prioritised | | |
| ADM-02 | Workshop management | Admin logged in | Search/add/edit/deactivate database workshop | Actions work and labeled form/table remain usable | | |
| ADM-03 | Workshop upload | Admin logged in | Upload unsupported or oversized file | Upload is rejected safely | | |
| ADM-04 | Service management | Admin logged in | Add/edit/deactivate service | Service data updates and validation values remain | | |
| ADM-05 | Availability | Database workshop exists | Add/block/delete future slot | Valid changes save; a slot with active bookings cannot be deleted | | |
| ADM-06 | Customer management | Customer exists | Search and deactivate customer | Correct account changes status | | |
| ADM-07 | Payment reporting | Payment data exists | Filter payments and reports | Totals use selected period/status and tables remain readable | | |
| ADM-08 | Review moderation | Pending review exists | Use moderation actions | Current action is disabled and status changes safely | | |
| SEC-01 | SQL injection | Login/search/form open | Enter `' OR 1=1 --` | Prepared queries treat value as data; no bypass occurs | | |
| SEC-02 | CSRF | Logged in | Send state-changing POST without/with invalid token | Request is rejected with HTTP 419 | | |
| SEC-03 | IDOR | Customer logged in | Request another user's booking/payment/vehicle | Record is not exposed or modified | | |
| SEC-04 | Upload execution | Upload folder available | Attempt executable upload/request | MIME/extension validation and `.htaccess` protections reject execution | | |
| SEC-05 | API key exposure | Google key configured server-side | Inspect HTML/JavaScript/network page source | Key is not rendered into public HTML or JavaScript | | |
| A11Y-01 | Keyboard | Any major page | Navigate by keyboard only | Logical focus order and visible focus indicators are present | | |
| A11Y-02 | Labels | Forms open | Inspect labels/errors/required indicators | Controls have associated visible labels and understandable errors | | |
| A11Y-03 | Status meaning | Status cards/tables visible | Inspect badges | Status includes readable text/icon, not colour alone | | |
| A11Y-04 | Reduced motion | OS reduced-motion enabled | Use interactive pages | Nonessential animation is effectively reduced | | |
| RESP-01 | Mobile 360/390 | Browser responsive mode | Test homepage, results, forms, tables and dashboards | No unintended page-level horizontal scrolling; actions remain reachable | | |
| RESP-02 | Tablet 768 | Browser responsive mode | Test customer/admin navigation | Sidebar becomes usable horizontal navigation and content is not covered | | |
| RESP-03 | Desktop 1024–1920 | Browser responsive mode | Test major pages | Content widths, cards and whitespace remain balanced | | |
| HOST-01 | XAMPP | SQL imported and config set | Open application and complete smoke flow | PHP connects and core pages work | | |
| HOST-02 | InfinityFree | Files in `htdocs`, DB imported, production config | Open site over HTTPS | Database, sessions, assets and server-side Places calls operate within host support | | |


## Connected external workshop payment workflow

| Test ID | Module | Steps | Expected result |
|---|---|---|---|
| EXT-PAY-01 | Admin workshop request | Set a Pending request directly to Confirmed | Update is rejected because the workshop must be contacted first. |
| EXT-PAY-02 | Admin workshop request | Set Contacted request to Confirmed without an amount | Update is rejected and asks for the workshop-approved amount. |
| EXT-PAY-03 | Customer bookings | Approve a Contacted request with a valid amount | Customer sees Approved — Payment Required and a Pay button. |
| EXT-PAY-04 | Customer payment | Record payment for the approved request | One payment record is created and a printable external receipt opens. |
| EXT-PAY-05 | Duplicate payment | Reopen the payment URL after payment | Existing receipt opens; a duplicate payment is not created. |
| EXT-PAY-06 | Admin completion | Try to mark Confirmed request Completed before payment | Update is rejected. |
| EXT-PAY-07 | Admin completion | Mark a paid request Completed | Status is updated successfully. |
| EXT-PAY-08 | Sidebar counts | Review customer/admin sidebar badges before and after payment | Counts reflect active bookings, required payments and pending actions. |
