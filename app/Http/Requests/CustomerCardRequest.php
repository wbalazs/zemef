<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $card = $this->route('customercard');
        $rules = [
            'name' => 'required|string|max:255',
            'code' => [$card ? 'required' : 'nullable', 'string', 'max:50', Rule::unique('customer_cards', 'code')->ignore(is_object($card) ? $card->id : $card)],
            'type' => 'required|in:percent,price,product_item',
            'value' => ['nullable', 'numeric', 'min:0', ...($this->input('type') === 'percent' ? ['max:100'] : [])],
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_active' => 'required|boolean',
            'businesses' => 'nullable|array',
            'businesses.*' => 'integer|distinct|exists:businesses,business_id',
            'customers' => 'nullable|array',
            'customers.*' => 'integer|distinct|exists:customers,customer_id',
            'products' => 'nullable|array',
            'products.*' => 'integer|distinct|exists:inventory,inventory_id',
            'rules' => 'nullable|array:purchase_min,purchase_max,redeem_percent,point_amount,point_value,tier_points,point_expiry_months,inactivity_months,product_types,categories,scrap_gold,scrap_silver,services',
            'rules.purchase_min' => 'nullable|numeric|min:0',
            'rules.purchase_max' => ['nullable', 'numeric', 'min:0', ...($this->filled('rules.purchase_min') ? ['gte:rules.purchase_min'] : [])],
            'rules.redeem_percent' => 'nullable|numeric|min:0|max:100',
            'rules.point_amount' => 'nullable|required_with:rules.point_value|numeric|gt:0',
            'rules.point_value' => 'nullable|required_with:rules.point_amount|numeric|gt:0',
            'rules.tier_points' => 'nullable|numeric|min:0',
            'rules.point_expiry_months' => 'nullable|integer|min:1|max:1200',
            'rules.inactivity_months' => 'nullable|integer|min:1|max:1200',
        ];
        foreach (['product_types' => 'master_product_types,product_type_id', 'categories' => 'categories,id', 'services' => 'customer_card_services,id'] as $section => $table) {
            $rules["rules.$section"] = 'nullable|array';
            $rules["rules.$section.*"] = 'array:id,type,value';
            $rules["rules.$section.*.id"] = 'required|integer|distinct|exists:' . $table;
            $rules["rules.$section.*.type"] = 'required|in:percent,price';
            $rules["rules.$section.*.value"] = 'required|numeric|min:0';
        }
        foreach (['scrap_gold', 'scrap_silver'] as $section) {
            $rules["rules.$section"] = 'nullable|array:type,value';
            $rules["rules.$section.type"] = 'required_with:rules.' . $section . '.value|in:percent,price';
            $rules["rules.$section.value"] = 'nullable|numeric|min:0';
        }

        return $rules;
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            foreach (['product_types', 'categories', 'services', 'scrap_gold', 'scrap_silver'] as $section) {
                $rows = $this->input("rules.$section", []);
                if (!is_array($rows)) {
                    continue;
                }
                if (in_array($section, ['scrap_gold', 'scrap_silver'])) {
                    $rows = [$rows];
                }
                foreach ($rows as $index => $row) {
                    if (is_array($row) && ($row['type'] ?? null) === 'percent' && is_numeric($row['value'] ?? null) && $row['value'] > 100) {
                        $validator->errors()->add("rules.$section.$index.value", 'A százalék legfeljebb 100 lehet.');
                    }
                }
            }
        });
    }
}