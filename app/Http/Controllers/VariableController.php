<?php

namespace App\Http\Controllers;

use App\Services\Hie\EndpointCatalog;
use App\Services\Hie\VariableStore;
use Illuminate\Http\Request;

class VariableController extends Controller
{
    public function __construct(
        private VariableStore $variables,
        private EndpointCatalog $catalog,
    ) {}

    public function index()
    {
        return view('variables', ['variables' => $this->variables->all()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'vars' => ['array'],
            'vars.*' => ['nullable', 'string', 'max:5000'],
            'new_key' => ['nullable', 'regex:/^[A-Za-z0-9_\-]+$/', 'max:100'],
            'new_value' => ['nullable', 'string', 'max:5000'],
        ]);

        $this->variables->putMany($data['vars'] ?? []);

        if (! empty($data['new_key'])) {
            $this->variables->put($data['new_key'], $data['new_value'] ?? '');
        }

        return redirect()->route('variables')->with('status', 'Variables saved.');
    }

    public function reset()
    {
        $this->variables->reset();

        return redirect()->route('variables')->with('status', 'Variables reset to the defaults.');
    }

    public function testData()
    {
        return view('test-data', [
            'patients' => $this->catalog->testData('patients'),
            'doctors' => $this->catalog->testData('doctors'),
            'variables' => $this->variables->all(),
        ]);
    }

    public function useTestData(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:patient,doctor'],
            'index' => ['required', 'integer', 'min:0'],
        ]);

        if ($data['type'] === 'patient') {
            $p = $this->catalog->testData('patients')[$data['index']] ?? abort(404);
            $this->variables->putMany([
                'Patient_ID_type' => $p['id_type'],
                'Patient_ID_value' => $p['id'],
                'beneficiary_cr_id' => $p['cr_id'],
                'principal_member_cr_id' => $p['cr_id'],
                'principal_cr_id' => $p['cr_id'],
            ]);
            $message = "Test patient {$p['name']} ({$p['cr_id']}) is now active.";
        } else {
            $d = $this->catalog->testData('doctors')[$data['index']] ?? abort(404);
            $this->variables->putMany([
                'practitioner_id_type' => 'National ID',
                'practitioner_id_number' => $d['national_id'],
                'doctor_identification_number' => $d['national_id'],
                'practitioner_regulator' => $d['regulator'],
                'shr_practitioner_id' => $d['puid'],
            ]);
            $message = "Test doctor {$d['national_id']} ({$d['regulator']}) is now active.";
        }

        return back()->with('status', $message);
    }
}
