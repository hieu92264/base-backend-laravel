# Base Backend Laravel 12

Tai lieu nay khong chi de "chay duoc project". Muc tieu la de ban:

- hieu tai sao moi thanh phan ton tai
- co the tu build lai base backend nay tu dau
- giam phu thuoc vao AI
- luyen cach chia van de thanh tung lop ro rang: Request -> Controller -> Interface -> Service -> Exception

Neu ban doc het file nay va tu lam lai duoc trong mot repo moi, luc do base nay moi thuc su la cua ban.

## 1. Muc tieu cua base backend nay

Base nay duoc xay de dung lai cho nhieu du an API sau nay, voi cac thanh phan nen:

- JWT auth
- register / login / logout
- forgot password / reset password
- role - permissio
- middleware kiem tra permission
- global scope cho `is_active = 'Y'`
- seed admin mac dinh
- response JSON thong nhat
- business exception thong nhat
- cau truc code theo huong:

```text
FormRequest -> Controller -> Interface -> Service
```

Day la muc tieu quan trong nhat: code phai co cau truc de mo rong, test, va giao cho nguoi khac doc duoc.

## 2. Tech stack hien tai

- PHP 8.2+
- Laravel 12
- MySQL
- tymon/jwt-auth
- Laravel Notifications / Mail
- Eloquent ORM

## 3. Ket qua cuoi cung cua project hien tai

Project hien tai da co:

- Auth API trong `routes/auth.php`
- Route auto-load trong `bootstrap/app.php`
- Models:
  - `User`
  - `Role`
  - `Permission`
  - `RolePermission`
- Global scope:
  - `app/Models/Scopes/ActiveScope.php`
  - `app/Models/Concerns/HasActiveScope.php`
- Middleware permission:
  - `app/Http/Middleware/EnsureUserHasPermission.php`
- Auth theo interface/service:
  - `app/Services/Contracts/AuthServiceInterface.php`
  - `app/Services/AuthService.php`
- Business exception:
  - `app/Exceptions/BusinessException.php`
- Seed admin:
  - `database/seeders/AdminAccessSeeder.php`

## 4. Tu duy kien truc: vi sao phai tach lop

Neu ban viet tat ca trong controller, project se gap 4 van de:

1. Kho test
2. Kho mo rong
3. Logic bi lap lai
4. Controller phinh to, doc met

Vi vay project nay dang theo huong:

### FormRequest

Nhiem vu:

- validate input
- authorize neu can
- giu cho controller sach

Vi du:

- `RegisterRequest`
- `LoginRequest`
- `ForgotPasswordRequest`
- `ResetPasswordRequest`
- `ChangePasswordRequest`

### Controller

Nhiem vu:

- nhan request da validate
- goi service thong qua interface
- tra response JSON

Controller khong nen chua business logic dai.

### Interface

Nhiem vu:

- dat hop dong cho service
- giam phu thuoc vao implementation cu the
- de test/mock sau nay

### Service

Nhiem vu:

- chua business logic
- khong quan tam HTTP layer
- xu ly giao tiep giua model, notification, auth, mail, token

### Exception

Nhiem vu:

- dong nhat cach bao loi nghiep vu
- giu cho controller khong phai `if/else` qua nhieu

## 5. Quy trinh tu build lai base backend nay tu dau

Phan nay la phan quan trong nhat.

### Buoc 1: Tao project Laravel

```bash
composer create-project laravel/laravel backend
cd backend
```

Muc tieu:

- tao bo khung Laravel sach
- co san routing, middleware, service container, migrations, Eloquent

### Buoc 2: Cai JWT auth

```bash
composer require tymon/jwt-auth
php artisan vendor:publish --provider="Tymon\JWTAuth\Providers\LaravelServiceProvider"
php artisan jwt:secret
```

Muc tieu:

- dung JWT thay vi session auth cho API
- co `config/jwt.php`
- co `JWT_SECRET` trong `.env`

Can luu y:

- package nay dung mot token co hanh vi "hybrid": vua la access token vua co the duoc refresh trong khoang `refresh_ttl`
- khi goi `refresh()`, token cu bi invalidate

Phan nay khong nen doan mo. Hay doc link tham khao o cuoi file.

### Buoc 3: Cau hinh auth guard

Sua `config/auth.php`:

- tao guard `api`
- driver: `jwt`
- provider: `users`

Muc tieu:

- de middleware `auth:api` hoat dong

### Buoc 4: Thiet ke schema du lieu

Base nay dung cac bang:

- `roles`
- `users`
- `permissions`
- `role_permissions`
- `password_reset_tokens`

Tu duy schema:

- `users.role_id` la quan he user -> role
- `role_permissions` la bang pivot role <-> permission
- `permissions.parent_id` cho phep mo rong thanh cay menu/quyen
- `is_active` dung cho soft disable nghiep vu, khong phai soft delete

### Buoc 5: Tao migrations

Project hien tai da co:

- `create_roles_table`
- `create_users_table`
- `create_permissions_table`
- `create_role_permissions_table`
- `add_username_to_users_table`

Can hieu ro:

- `username` duoc them rieng vi login ho tro ca `username` va `email`
- `name` duoc xem la full name

### Buoc 6: Tao model va relations

Models chinh:

- `User`
- `Role`
- `Permission`
- `RolePermission`

Relation:

- `User belongsTo Role`
- `Role hasMany User`
- `Role belongsToMany Permission`
- `Permission belongsToMany Role`
- `Permission` co `parent` va `children`

Tu duy:

- neu relation khong ro, middleware permission se kho viet
- neu relation sai, eager loading se tao N+1 query

### Buoc 7: Them global scope `is_active`

Project hien tai co:

- `app/Models/Scopes/ActiveScope.php`
- `app/Models/Concerns/HasActiveScope.php`

Muc tieu:

- tranh viec luc nao cung phai viet:

```php
where('is_active', 'Y')
```

Tac dong:

- moi query mac dinh cua `User`, `Role`, `Permission` chi lay ban ghi active

Lo mat trai:

- neu can lay ca inactive, phai bo scope:

```php
User::withInactive()->get();
User::withoutGlobalScope(\App\Models\Scopes\ActiveScope::class)->get();
```

Tu duy can co:

- global scope rat tien
- nhung khong duoc dung mu quang
- cai gi scope vao thi phai hieu no anh huong den login, reset password, relations, seeding

### Buoc 8: Tao auth requests

Project co:

- `RegisterRequest`
- `LoginRequest`
- `ForgotPasswordRequest`
- `ResetPasswordRequest`
- `ChangePasswordRequest`

Muc tieu:

- validate o dung cho
- controller khong phai viet `Validator::make(...)`

Quy tac:

- request validate input
- service xu ly nghiep vu

### Buoc 9: Xay auth theo Interface + Service

Project co:

- `AuthServiceInterface`
- `AuthService`
- bind trong `AppServiceProvider`

Muc tieu:

- controller khong xu ly nghiep vu
- business logic dua ve service
- sau nay de test hoac doi implementation

Flow hien tai:

```text
Request -> AuthController -> AuthServiceInterface -> AuthService
```

### Buoc 10: Tao auth endpoints

Project hien tai co:

- `POST /api/auth/register`
- `POST /api/auth/login`
- `POST /api/auth/logout`
- `GET /api/auth/me`
- `POST /api/auth/refresh`
- `POST /api/auth/change-password`
- `POST /api/auth/forgot-password`
- `POST /api/auth/reset-password`

Tu duy auth:

- `register`: tao user moi va gui email thong bao
- `login`: chap nhan `username` hoac `email`
- `logout`: invalidate token hien tai
- `me`: tra thong tin user dang dang nhap
- `refresh`: cap token moi
- `change-password`: doi mat khau khi dang nhap
- `forgot-password`: gui link/token reset
- `reset-password`: cap nhat mat khau tu token reset

### Buoc 11: Gui email bang Notification

Project co:

- `RegistrationSuccessfulNotification`
- `ResetPasswordNotification`

Vi sao dung notification:

- gon hon so voi tu viet mail thu cong
- de doi kenh gui sau nay
- thong nhat voi he sinh thai Laravel

Luu y:

- project hien tai dang gui mail truc tiep
- production nen dua notification vao queue

### Buoc 12: Tu dong load route files

Thay vi chi co `routes/api.php`, project hien tai dung `bootstrap/app.php` de auto-load tat ca file route trong `routes/`, tru:

- `web.php`
- `console.php`

Muc tieu:

- tach route theo module
- de co:
  - `routes/auth.php`
  - sau nay co the them `routes/user.php`, `routes/role.php`, `routes/permission.php`

Tu duy:

- route file la theo module
- controller la theo module
- request la theo module

### Buoc 13: Them permission middleware

Project co:

- `app/Http/Middleware/EnsureUserHasPermission.php`

Alias dang ky trong `bootstrap/app.php`:

```php
'permission' => EnsureUserHasPermission::class
```

Cach dung:

```php
Route::get('/users', ...)->middleware(['auth:api', 'permission:users.view']);
```

Hoac:

```php
Route::post('/users', ...)->middleware(['auth:api', 'permission:users.create,users.update']);
```

Trong middleware, user se duoc kiem tra qua:

- `hasPermission()`
- `hasAnyPermission()`

### Buoc 14: Tao response convention

Project co trait:

- `app/Traits/ApiResponse.php`

Muc tieu:

- moi response co chung dinh dang
- frontend de xu ly hon
- giam tinh "moi controller mot kieu JSON"

Dang response thanh cong:

```json
{
  "success": true,
  "message": "Request successful.",
  "data": {},
  "meta": {
    "timestamp": "...",
    "url": "..."
  }
}
```

Dang response loi:

```json
{
  "success": false,
  "message": "Request failed.",
  "data": null,
  "errors": {},
  "meta": {
    "timestamp": "...",
    "url": "..."
  }
}
```

### Buoc 15: Them business exception

Project co:

- `app/Exceptions/BusinessException.php`

Va duoc render trong `bootstrap/app.php`.

Muc tieu:

- service co the `throw` loi nghiep vu
- controller khong phai tu xu ly tung loi bang `if/else`

Vi du:

- login sai
- current password sai
- token reset khong hop le

Tu duy quan trong:

- validation error != business error
- auth error != permission error
- 404 != 422 != 401 != 403

Neu ban khong tach ro nhung loai loi nay, API se nhanh chong tro nen lo xon.

### Buoc 16: Tao admin seed

Project co:

- `database/seeders/AdminAccessSeeder.php`

Seeder nay tao:

- role `admin`
- full permission mac dinh
- account admin mac dinh

Thong tin mac dinh hien tai:

- email: `admin@example.com`
- username: `admin`
- password: `password`

Muc tieu:

- clone project xong co the login ngay
- de test permission middleware

### Buoc 17: Tao factories

Project co:

- `UserFactory`
- `RoleFactory`
- `PermissionFactory`

Factories giup:

- seed du lieu nhanh
- viet test sau nay
- tao du lieu mau khong can insert tay

## 6. Cach chay project nay tu dau

### Cai dependencies

```bash
composer install
```

### Tao file env

```bash
copy .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Neu `.env` da ton tai thi khong can 2 lenh cuoi.

### Cau hinh database trong `.env`

Vi du:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=template_backend
DB_USERNAME=root
DB_PASSWORD=
```

### Cau hinh mail

Vi du:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your_mail@gmail.com
MAIL_PASSWORD=your_app_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=your_mail@gmail.com
MAIL_FROM_NAME="${APP_NAME}"
```

Neu co frontend rieng:

```env
FRONTEND_URL=http://localhost:3000
```

### Chay migration va seed

```bash
php artisan migrate --force
php artisan db:seed --force
```

### Chay server

```bash
php artisan serve
```

## 7. Thu tu doc source code de hieu project

Neu ban moi, dung doc lung tung. Doc theo thu tu nay:

1. `routes/auth.php`
2. `app/Http/Controllers/Auth/AuthController.php`
3. `app/Http/Requests/Auth/*`
4. `app/Services/Contracts/AuthServiceInterface.php`
5. `app/Services/AuthService.php`
6. `app/Models/User.php`
7. `app/Models/Role.php`
8. `app/Models/Permission.php`
9. `app/Http/Middleware/EnsureUserHasPermission.php`
10. `bootstrap/app.php`
11. `app/Traits/ApiResponse.php`
12. `app/Exceptions/BusinessException.php`
13. `database/seeders/AdminAccessSeeder.php`

Neu doc theo thu tu nay, ban se thay duoc luong di cua du lieu va trach nhiem tung lop.

## 8. Cach tu suy nghi thay vi phu thuoc AI

Phan nay rat quan trong.

### Nguyen tac 1: Luon hoi "doan code nay thuoc lop nao?"

Vi du:

- validate -> Request
- nghiep vu -> Service
- HTTP -> Controller
- loi nghiep vu -> Exception
- data access -> Model / Query

Neu ban dat sai lop, ve sau sua rat met.

### Nguyen tac 2: Moi khi them tinh nang, ve luong xu ly truoc

Vi du them "tao user":

```text
route -> request -> controller -> interface -> service -> model -> response
```

Neu khong ve luong xu ly, ban se code theo cam tinh.

### Nguyen tac 3: Hoi "neu mai doi yeu cau thi sao?"

Vi du:

- hom nay login bang email
- mai login bang username + email

Neu logic nam trong service, sua se de hon.

### Nguyen tac 4: Hoi "cai nay la technical rule hay business rule?"

Vi du:

- `email` phai dung format -> validation rule
- user inactive khong duoc login -> business rule

Neu ban nham 2 thu nay, handler loi se vo tung.

### Nguyen tac 5: Hoi "co lap lai khong?"

Neu co:

- tach trait
- tach helper
- tach service
- tach middleware

Nhung khong duoc tach vo toi va.

### Nguyen tac 6: Moi khi AI dua code, bat AI giai thich 3 dieu

1. Tai sao dat code o file nay?
2. Tai sao khong dat o file khac?
3. Neu mai thay doi yeu cau, code nay se vo o dau?

Neu AI khong tra loi ro 3 cau nay, dung copy code.

## 9. Cach tu luyen de khong bi "dan di"

Ban co the dung chinh project nay de tu luyen:

### Bai tap 1

Tu xoa `AuthService`, roi tu viet lai tu dau ma khong nhin code.

### Bai tap 2

Tu them module `User Management` voi:

- `index`
- `show`
- `store`
- `update`
- `destroy`

va bat buoc theo dung flow:

```text
FormRequest -> Controller -> Interface -> Service
```

### Bai tap 3

Tu them route:

```php
->middleware(['auth:api', 'permission:users.view'])
```

roi tu test vi sao admin di qua duoc, user thuong thi khong.

### Bai tap 4

Tu sua `BusinessException` de ho tro them `error_code`.

### Bai tap 5

Tu viet `Feature Test` cho:

- login success
- login fail
- forgot password
- permission deny

Neu ban lam duoc 5 bai tap nay ma khong can AI viet thay, tu duy cua ban se len rat nhanh.

## 10. Diem manh hien tai cua base nay

- Cau truc da co dinh huong kien truc ro
- Auth da dung duoc
- Role/permission da dung duoc
- Middleware permission da dung duoc
- Seed admin da co
- Response JSON da thong nhat
- Business exception da co

## 11. Nhung gi con thieu neu muon thanh "production-ready base"

Nen lam tiep:

- Resource classes de format output thay vi array tay
- Feature tests
- CRUD foundation cho module chung
- API docs
- Queue cho mail/notification
- Audit log
- Cache cho permission
- Rate limiting chi tiet hon
- API versioning, vi du `/api/v1`

## 12. Quy tac mo rong cho du an sau nay

Moi module moi nen theo mau:

```text
app/Http/Controllers/ModuleX
app/Http/Requests/ModuleX
app/Services/Contracts/ModuleXServiceInterface.php
app/Services/ModuleXService.php
app/Models/ModuleX.php
routes/module-x.php
```

Trinh tu lam:

1. Tao migration
2. Tao model + relation
3. Tao request
4. Tao interface
5. Tao service
6. Tao controller
7. Tao routes
8. Gan middleware auth/permission
9. Seed neu can
10. Viet test

## 13. Canh bao quan trong ve JWT trong project nay

Phan nay rat quan trong vi de nham.

Project hien tai dang dung `tymon/jwt-auth`. Theo hanh vi cua package va thong tin trong issue tham khao:

- token duoc dung de access
- cung token do co the duoc refresh trong khoang `refresh_ttl`
- khi goi `refresh()`, token cu bi invalidate

He qua:

- khong nen goi `refresh()` mot cach vo toi va
- route refresh nen duoc hieu ro ve vong doi token
- frontend phai biet khi nao goi refresh

Day la diem ban can nam chac, neu khong se gap cac bug "token cu bi blacklist" hoac "refresh xong access token cu khong dung duoc".

## 14. Checklist tu danh gia ban than

Truoc khi coi la "hieu project", hay tu tra loi duoc cac cau nay ma khong nhin AI:

1. Vi sao `is_active` duoc dua vao global scope?
2. Vi sao `permission` nen la middleware?
3. Vi sao controller khong nen chua business logic?
4. Vi sao can interface cho service?
5. Khac nhau giua validation error va business exception?
6. Vi sao `loadMissing('role.permissions')` lai dung?
7. Vi sao `refresh()` trong JWT co the lam token cu mat hieu luc?
8. Vi sao seeder admin phai idempotent?

Neu ban tra loi duoc ro rang 8 cau nay, ban da khong con hoc theo kieu copy-paste nua.

## 15. Lenh huu ich

Kiem tra route:

```bash
php artisan route:list
```

Kiem tra migration:

```bash
php artisan migrate:status
```

Seed admin:

```bash
php artisan db:seed --class=AdminAccessSeeder --force
```

Refresh autoload:

```bash
composer dump-autoload
```

Kiem tra syntax nhanh:

```bash
php -l app/Services/AuthService.php
```

## 16. Tai lieu tham khao

Day la cac tai lieu nen doc de hieu ban chat thay vi chi hoc thuoc code.

### Laravel official docs

- Routing: https://laravel.com/docs/12.x/routing
- Middleware: https://laravel.com/docs/12.x/middleware
- Validation / Form Request: https://laravel.com/docs/12.x/validation
- Eloquent / Global Scopes: https://laravel.com/docs/12.x/eloquent
- Authentication: https://laravel.com/docs/12.x/authentication
- Resetting Passwords: https://laravel.com/docs/12.x/passwords
- Notifications: https://laravel.com/docs/12.x/notifications
- Mail: https://laravel.com/docs/12.x/mail
- Service Providers: https://laravel.com/docs/12.x/providers

### JWT auth tham khao

- tymon/jwt-auth package: https://github.com/tymondesigns/jwt-auth
- Ghi chu quan trong ve hanh vi refresh/invalidate:
  https://github.com/tymondesigns/jwt-auth/issues/2241

## 17. Cach doc tai lieu cho hieu that

Khi doc docs, dung doc de "biet". Doc de tra loi:

1. Van de nao docs dang giai quyet?
2. Laravel giai quyet bang abstraction nao?
3. Trong project cua minh, abstraction do nam o dau?
4. Khi nao khong nen dung no?

Vi du:

- Doc global scope -> hoi: khi nao nen bo scope?
- Doc middleware -> hoi: logic nao nen dat o middleware, logic nao khong?
- Doc service provider -> hoi: vi sao phai bind interface vao container?

Neu ban doc theo 4 cau hoi nay, toc do len trinh se nhanh hon rat nhieu so voi viec nhin AI viet code.

## 18. Ket luan

Base backend tot khong phai la base co nhieu file.

Base tot la base:

- co cau truc ro
- co quy uoc ro
- nguoi moi vao doc hieu duoc
- mo rong duoc ma khong vo
- bo AI ra van tu phat trien tiep duoc

Muc tieu cua ban khong nen la "nho nhieu code mau".
Muc tieu dung la:

- biet dat logic vao dung lop
- biet tach van de
- biet dat cau hoi dung
- biet doc docs de tu ra quyet dinh

Neu giu duoc cach nghi nay, AI se chi la cong cu tang toc, khong phai cai nang thay tu duy cua ban.
