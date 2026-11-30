<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Services\MenuService;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class UploadFilesController extends Controller
{
    public function __invoke(Request $request, MenuService $menus, SettingsService $settings, ?string $prefix = null): View
    {
        $division = $this->resolveDivision($prefix);

        if (! $division->has_payment) {
            throw new NotFoundHttpException;
        }

        $ftpTutorialPath = blank($division->url_prefix)
            ? '/ftp-tutorial'
            : '/'.$division->url_prefix.'-ftp-tutorial';

        return view('front.upload-files', [
            'division' => $division,
            'page' => (object) [
                'title' => 'Upload Files',
                'meta_title' => 'Upload Files',
                'meta_description' => null,
                'excerpt' => null,
                'blocks' => [],
            ],
            'menu' => $menus->tree($division, 'main'),
            'wetransferUrl' => (string) $settings->get('wetransfer_url', 'https://wetransfer.com/', $division),
            'ftpSoftwareUrl' => (string) $settings->get('ftp_software_url', 'https://filezilla-project.org/download.php?type=client', $division),
            'uploadInformation' => (string) $settings->get(
                'upload_information',
                'Upload your project files through WeTransfer for a quick handoff, or request an FTP account when you need ongoing transfers. Please include your Job ID in the WeTransfer message when you have one.',
                $division,
            ),
            'ftpTutorialUrl' => $ftpTutorialPath,
        ]);
    }

    private function resolveDivision(?string $prefix): Division
    {
        if ($prefix === null || $prefix === '') {
            $division = Division::image();
        } elseif ($prefix === 'video') {
            $division = Division::video();
        } elseif ($prefix === 'it') {
            $division = Division::it();
        } else {
            throw new NotFoundHttpException;
        }

        if ($division === null || ! $division->is_active) {
            throw new NotFoundHttpException;
        }

        return $division;
    }
}
