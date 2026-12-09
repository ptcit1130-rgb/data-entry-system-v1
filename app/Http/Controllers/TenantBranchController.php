<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTenantBranchRequest;
use App\Http\Requests\UpdateTenantBranchRequest;
use App\Models\ProductCategory;
use App\Models\TenantBranch;
use App\Support\CurrentTenant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TenantBranchController extends Controller
{
  /**
   * Display a listing of the resource.
   */
  public function index(Request $request): Response
  {
    $user    = $request->user();
    $isSuper = $user->hasRole('super admin');

    $tenantBranches = TenantBranch::query()
      ->when(! $isSuper, fn($q) => $q->where('id', $user->tenant_branch_id))
      ->latest()
      ->get();

    return Inertia::render('tenant-branch/page', [
      'tenant_branches' => TenantBranch::latest()->get(),                            // scoped
      'can'             => ['adminRole' => app(CurrentTenant::class)->isGlobal()],
    ]);
  }

  /**
   * Store a newly created resource in storage.
   */
  public function store(
    StoreTenantBranchRequest $request
  ) {
    TenantBranch::create($request->validated());
    
    $request->user()
      ->tenantBranch()
      ->create($request->validated());

    Inertia::flash('toast', ['type' => 'success', 'message' => __('Tenant branch created successfully.')]);

    return back();
  }

  /**
   * Display the specified resource.
   */
  public function show(Request $request, TenantBranch $tenantBranch)
  {
    $user = $request->user();

    abort_unless(
      $user->hasRole('super admin') || $user->tenant_branch_id === $tenantBranch->id,
      403
    );

    $inventoryMovement = $tenantBranch
      ->inventoryMovements()
      ->with(['tenantBranch', 'productCategory'])
      ->get();

    return Inertia::render('inventory-movement/page', [
      'tenant_branches'    => $tenantBranch,
      'inventory_products' => $inventoryMovement,
      'product_categories' => ProductCategory::all()
    ]);
  }

  /**
   * Update the specified resource in storage.
   */
  public function update(
    UpdateTenantBranchRequest $request,
    TenantBranch $tenantBranch
  ) {
    $tenantBranch->update($request->validated());

    Inertia::flash('toast', ['type' => 'success', 'message' => __('Tenant branch updated successfully.')]);

    return back();
  }

  /**
   * Remove the specified resource from storage.
   */
  public function destroy(TenantBranch $tenantBranch)
  {
    $tenantBranch->delete();

    Inertia::flash('toast', ['type' => 'success', 'message' => __('Tenant branch deleted successfully.')]);

    return back();
  }
}
