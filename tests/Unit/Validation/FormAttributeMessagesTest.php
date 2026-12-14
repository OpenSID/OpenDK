<?php

namespace Tests\Feature\Validation;

use App\Http\Requests\EventRequest;
use App\Http\Requests\FaqRequest;
use Illuminate\Support\Facades\Validator;

describe('Pesan validasi memakai label bahasa Indonesia', function () {
    test('event_name, attendants, dan description memakai label form', function () {
        $request = new EventRequest();

        $validator = Validator::make([], $request->rules(), [], $request->attributes());

        expect($validator->errors()->get('event_name'))->toContain('Isian Nama Kegiatan wajib diisi.')
            ->and($validator->errors()->get('attendants'))->toContain('Isian Orang yang hadir wajib diisi.')
            ->and($validator->errors()->get('description'))->toContain('Isian Deskripsi wajib diisi.');
    });

    test('question memakai label Pertanyaan', function () {
        $request = new FaqRequest();

        $validator = Validator::make([], $request->rules(), [], $request->attributes());

        expect($validator->errors()->get('question'))->toContain('Isian Pertanyaan wajib diisi.');
    });
});
