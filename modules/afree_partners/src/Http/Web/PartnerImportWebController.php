<?php

declare(strict_types=1);

namespace Afree\Partners\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Partners\Application\ImportPartners;
use Afree\Partners\Domain\PartnerArchived;
use Afree\Partners\Domain\PartnerInvalid;
use Afree\Partners\Http\Web\Concerns\HandlesPartnerWeb;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Web screen for CSV imports. The import use case returns a report of accepted
 * and rejected lines; nothing fails silently.
 */
final class PartnerImportWebController
{
    use HandlesPartnerWeb;

    public function index(Request $request, Navigation $navigation, Authorizer $authorizer): View
    {
        $report = session('import_report');
        if (! is_array($report)) {
            $report = null;
        }

        /** @var view-string $view */
        $view = 'partners::partners.import';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'report' => $report,
        ]);
    }

    public function store(Request $request, ImportPartners $importPartners): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:2048']]);

        $file = $request->file('file');

        if (! $file instanceof UploadedFile) {
            throw ValidationException::withMessages(['file' => __('partners::ui.import.file_required')]);
        }

        try {
            $report = $importPartners((string) $file->get());
        } catch (PartnerArchived|PartnerInvalid $e) {
            return back()->withInput()->withErrors(['file' => $e->getMessage()]);
        }

        return redirect()
            ->route('partners.import')
            ->with('import_report', $report->toApiArray())
            ->with('status', __('partners::ui.messages.imported', [
                'imported' => $report->imported,
                'rejected' => $report->rejected,
            ]));
    }
}
