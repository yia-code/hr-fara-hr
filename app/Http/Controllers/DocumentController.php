<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Sarcina;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DocumentController extends Controller
{
    /** Документ видят директор, бухгалтер, сам сотрудник и тот, кому он назначен задачей. */
    public function show(Request $request, Document $document): Response
    {
        $actor = $this->actor($request);
        abort_unless(in_array($actor->rol, ['director', 'contabil'], true) || $document->angajat_id === $actor->id
            || Sarcina::where('document_id', $document->id)->pentru($actor)->exists(), 403);

        return response($document->continut)
            ->header('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'");
    }
}
