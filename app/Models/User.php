<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use App\Traits\LogsActivity;

class User extends Authenticatable
{
  use HasApiTokens, HasFactory, Notifiable, HasRoles, LogsActivity, BelongsToCompany;

  /**
   * The attributes that are mass assignable.
   *
   * @var array<int, string>
   */

  protected $fillable = [
    'branch_ids',
    'employee_id',
    'company_id',
    'name',
    'first_name',
    'last_name',
    'phone',
    'company_contact',
    'address',
    'city',
    'country',
    'bio',
    'image_name',
    'email',
    'password',
    'username',
    'type',
    'department_id',
    'status',
  ];

  public static array $rules = [
    'first_name' => 'required|string|max:255',
    'branch_ids' => 'required|array',
    'company_id' => 'nullable|exists:companies,id',
    'branch_ids.*' => 'required',
    'last_name' => 'nullable|string|max:255',
    'email' => 'nullable|string|max:255|email|unique:users',
    'username' => 'nullable|string|max:255|unique:users',
    'password' => 'min:6|string|required|confirmed',
    'address' => 'nullable|string|max:255',
    'bio' => 'nullable|string|max:255',
    'image_name' => 'nullable|string|max:100',
    'phone' => 'nullable|string|max:50',
    'company_contact' => 'nullable|string|max:50',
    'roles' => 'required',
    'employee_id' => 'nullable|exists:employees,id'
  ];

  /**
   * The attributes that should be hidden for serialization.
   *
   * @var array<int, string>
   */
  protected $hidden = ['password', 'remember_token'];

  /**
   * The attributes that should be cast.
   *
   * @var array<string, string>
   */
  protected $casts = [
    'email_verified_at' => 'datetime',
    'password' => 'hashed',
    'branch_ids' => 'array',
    'favorite_rider_ids' => 'array',
    'favorite_employee_ids' => 'array',
    'favorite_loan_ids' => 'array',
  ];

  public function company()
  {
    return $this->belongsTo(Company::class, 'company_id');
  }


  public function department()
  {
    return $this->belongsTo(Departments::class, 'department_id', 'id');
  }

  public function employee()
  {
    return $this->belongsTo(Employee::class, 'employee_id', 'id');
  }

  public function emailAccounts()
  {
    return $this->belongsToMany(EmailAccount::class, 'email_account_user')
      ->withTimestamps();
  }

  public function activeEmailAccounts()
  {
    return $this->emailAccounts()->where('email_accounts.status', EmailAccount::STATUS_ACTIVE);
  }

  public function whatsappConnections()
  {
    return $this->belongsToMany(WhatsAppConnection::class, 'whatsapp_connection_user', 'user_id', 'whatsapp_connection_id')
      ->withTimestamps();
  }

  public function activeWhatsAppConnections()
  {
    return $this->whatsappConnections()->where('whatsapp_connections.status', WhatsAppConnection::STATUS_ACTIVE);
  }

  public function getBranchesAttribute()
  {
    $branchIds = $this->branch_ids;
    if (! is_array($branchIds)) {
      $branchIds = json_decode((string) ($branchIds ?? '[]'), true) ?: [];
    }

    return Branch::whereIn('id', $branchIds)->get();
  }

  public function branchDropdown($all = null)
  {
    $options = Branch::whereIn('id', app('user_branches'))
      ->orderBy('name')
      ->get(['id', 'name', 'code'])
      ->mapWithKeys(function (Branch $branch) {
        $label = $branch->code
          ? $branch->name . ' (' . $branch->code . ')'
          : $branch->name;

        return [$branch->id => $label];
      });

    if ($all) {
      return $options->prepend('All', null)->toArray();
    }else{
      return $options->prepend('select', '')->toArray();
    }
  }

  public function hasMultiplebranches()
  {
    $branchIds = app('user_branches') ?? [];
    return count($branchIds) > 1;
  }

  public function branchById($branchId)
  {
    return Branch::find($branchId);
  }

  public function isAdmin()
  {
    return $this->hasAnyRole(['Administrator', 'Super Admin']);
  }

  /**
   * Preferred WhatsApp digits: company_contact, then phone.
   */
  public function whatsappPhone(): ?string
  {
    foreach ([$this->company_contact ?? null, $this->phone ?? null] as $raw) {
      $digits = \App\Support\PhoneNumber::toWhatsAppDigits(is_string($raw) ? $raw : null);
      if (\App\Support\PhoneNumber::isValidWhatsAppDigits($digits)) {
        return $digits;
      }
    }

    return null;
  }

  /**
   * Display string for WhatsApp recipient picker (raw preferred contact).
   */
  public function whatsappPhoneDisplay(): ?string
  {
    foreach ([$this->company_contact ?? null, $this->phone ?? null] as $raw) {
      $raw = is_string($raw) ? trim($raw) : '';
      if ($raw === '') {
        continue;
      }
      $digits = \App\Support\PhoneNumber::toWhatsAppDigits($raw);
      if (\App\Support\PhoneNumber::isValidWhatsAppDigits($digits)) {
        return $raw;
      }
    }

    return null;
  }
}
