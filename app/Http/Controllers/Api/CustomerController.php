<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;

class CustomerController extends Controller
{
    // نمایش لیست مشتریان
    public function index()
    {
        $customers = Customer::all();

        return response()->json($customers);
    }

    // ثبت مشتری جدید
    public function store(StoreCustomerRequest $request)
    {
        $validated = $request->validated();

        $customer = Customer::create($validated);

        return response()->json($customer, 201);
    }

    // نمایش اطلاعات یک مشتری
    public function show(Customer $customer)
    {
        return response()->json($customer);
    }

    // ویرایش مشتری
    public function update(
        UpdateCustomerRequest $request,
        Customer $customer
    ) {
        $validated = $request->validated();

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $customer->update($validated);

        return response()->json($customer);
    }

    // حذف مشتری
    public function destroy(Customer $customer)
    {
        $customer->delete();

        return response()->json([
            'message' => 'مشتری با موفقیت حذف شد.'
        ]);
    }
}
