<?php

namespace App\Livewire\App\Verify;

use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\Attributes;
use Livewire\WithFileUploads;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

use App\Enums\Hash;

use App\Trait\HasNotify;

class Main extends Component
{
    use WithFileUploads, HasNotify;
    
    /** @var TemporaryUploadedFile|null */
    public $file;
    public $fileContent;
    public $listSignature = [];
    public $limitSize = 25 * 1024 * 1024;
    public $limitFile = 1;
    public $acceptType = ['application/pdf', 'application/acrobat', 'application/nappdf', 'application/x-pdf', 'image/pdf'];
    protected $acceptSignature = ['adbe.pkcs7.detached'];
    
    public $is_process = false;
    
    public function verify() {
        ini_set('max_execution_time', 5 * 60);
        
        $pdfContent = file_get_contents($this->file->getPathname());
        $this->listSignature = []; // selalu ada
        
        if ($pdfContent === false) {
            $this->dispatch('verify_pdf_done', [
                'status' => false,
                'error' => 'Failed to read PDF file',
            ]);
            return;
        }
        
        $posByteRange = strpos($pdfContent, '/ByteRange');
        
        if ($posByteRange !== false) {
            $this->fileContent = $pdfContent;
            try {
                $this->foundByteRange();
            } catch (\Throwable $e) {
                Log::error($e);
                $this->dispatch('verify_pdf_done', [
                    'status' => false,
                    'error' => $e->getMessage(),
                ]);
                return;
            }
        } else {
            $this->dispatch('verify_pdf_done', [
                'status' => false,
                'error' => 'PDF has no signature',
            ]);
            return;
        }
        
        $this->dispatch('verify_pdf_done', [
            'status' => !empty($this->listSignature),
        ]);
    }

    protected function foundByteRange() {
        
        try {
            $pdfContent = $this->fileContent;
            $this->fileContent = null;
            
            $listContent = $this->parsePdfObjects($pdfContent);
            
            if (!is_array($listContent)) {
                $msg = is_string($listContent) ? $listContent : 'PDF parse error';
                $this->dispatch('error_pdf_validate');
                $this->notify('danger', $msg, '');
                $this->listSignature = [];
                return;
            }
            
            $listSignature = [];
            
            foreach ($listContent as $content) {
                try {
                    $result = null;
                    
                    switch ($content['filter'] ?? '') {
                        case 'adbe.pkcs7.detached':
                            $result = $this->validate_pkcs7_detached($content, $pdfContent);
                            break;
                            
                        default:
                            throw new \Exception('Unsupported Filter');
                            break;
                    }
                    
                    if ($result) {
                        $listSignature[] = $result;
                    }
                } catch (\Throwable $e) {
                    Log::warning('Signature parse failed: '.$e->getMessage());
                    $listSignature[] = [
                        'error' => 'Signature parse failed: '.$e->getMessage()
                    ];
                }
            }
            
            $this->listSignature = $listSignature;
            
        } catch (\Throwable $e) {
            Log::error('foundByteRange error: '.$e->getMessage());
            $this->listSignature = [];
            $this->dispatch('verify_pdf_done', [
                'status' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    protected function validate_pkcs7_detached(array $content, string $pdfContent) {
        $binary = hex2bin($content['content']);
        $pem = $this->binaryToPemPKCS7($binary);
        $tempFile = $this->writeTempFile($binary);
            
        $cert = [];
        openssl_pkcs7_read($pem, $cert);
        $certParse = openssl_x509_parse($cert[0] ?? '');
        $certParse = $this->safeCertParse($certParse);
        
        $outputASN = shell_exec("openssl asn1parse -inform DER -in \"$tempFile\"");
        $outputCMS = shell_exec("openssl cms -inform DER -in \"$tempFile\" -cmsout -print");
            
        $parsedCMS = $this->parseCmsOutput($outputCMS);
        $messageDigest = $this->parseAsn1Output($outputASN);
        
        $algo = $parsedCMS['CMS_ContentInfo']['d.signedData']['digestAlgorithms']['algorithm'] ?? null;
        $algo = $algo ? explode(' ', $algo)[0] : null;
        
        // Validasi hash
        $dataToHash = substr($pdfContent, $content['byterange'][0], $content['byterange'][1])
                    . substr($pdfContent, $content['byterange'][2], $content['byterange'][3]);
        
        $md5 = Hash::MD5->hash($pdfContent);
        $hash = $algo ? hash($algo, $dataToHash) : null;
        $hash_valid = $hash && $messageDigest
            ? hash_equals($messageDigest, $hash)
            : false;
        
        return [
            'messageDigest'   => $messageDigest,
            'messageCheck'    => $hash,
            'validityAlgo'    => $algo,
            'validityMessage' => $hash_valid,
            'cert'            => $certParse,
            'md5'             => $md5,
            'format'          => $content['filter'],
            'signingTime'     => $content['signingTime'],
            'timezone'        => $content['timezone'],
        ];
    }
    
    
    protected function parsePdfObjects(string $pdfContent) {
        
        $pattern = '/(\d+)\s0\sobj(.*?)endobj/s';
        preg_match_all($pattern, $pdfContent, $matches, PREG_SET_ORDER);
        
        $listContent = [];
        foreach ($matches as $m) {
            $objContent = $m[2];
            
            if (!str_contains($objContent, '/ByteRange')) {
                continue;
            }
            
            // ByteRange
            if (!preg_match('/\/ByteRange\s*\[\s*(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s*\]/', $objContent, $mBR)) {
                continue;
            }
            $byteRange = [(int)$mBR[1], (int)$mBR[2], (int)$mBR[3], (int)$mBR[4]];
            
            // SubFilter
            $filter = null;
            if (preg_match('/\/SubFilter\s*\/(\S+)/', $objContent, $mFilter)) {
                $filter = strtolower(strtok($mFilter[1], '/'));
            }
            
            if (! in_array($filter, $this->acceptSignature)) {
                return 'Unsupport filter format';
            }
            
            // Contents
            $contentsHex = null;
            if (preg_match('/\/Contents\s*<([0-9A-Fa-f\s]*)>/', $objContent, $mContents)) {
                $contentsHex = preg_replace('/\s+/', '', $mContents[1]);
            }
            
            $certHex = null;
            if (preg_match('/\/Cert\s*\((.*?)\)/s', $objContent, $mCert)) {
                // Versi text / ASCII di dalam tanda kurung
                $certHex = $mCert[1];
            } elseif (preg_match('/\/Cert\s*<([0-9A-Fa-f\s]+)>/s', $objContent, $mCertHex)) {
                // Versi hex dump di dalam <...>
                $certHex = preg_replace('/\s+/', '', $mCertHex[1]);
            }
            
            $signingTime = null;
            if (preg_match('/\/M\s*\(D:(\d{14})([+\-]\d{2}\'\d{2}\')?\)/', $objContent, $mTime)) {
                $signingTime = $mTime[1]; // D:YYYYMMDDHHMMSS
                $timezone = $mTime[2] ?? '+00\'00\'';
            }
            
            if ($contentsHex) {
                $listContent[] = [
                    'byterange' => $byteRange,
                    'filter'    => $filter,
                    'content'   => $contentsHex,
                    'cert'      => $certHex,
                    'signingTime' => $signingTime,
                    'timezone'    => $timezone ?? null
                ];
            }
        }
        
        return $listContent;
    }
    
    protected function parseSignatureObject(array $content) {
        
        $results = [
            'filter' => $content['filter'],
            'byterange' => $content['byterange'],
            'asn1' => null,
            'cms' => null,
            'recursive' => false,
        ];
        
        // Normalisasi filter
        $filterRaw = $content['filter'];
        $filter = strtolower(strtok($filterRaw, '/'));
        
        // Simpan binary dari hex
        $binary = hex2bin($content['content']);
        $temp = tempnam(sys_get_temp_dir(), 'sig_');
        file_put_contents($temp, $binary);
        
        // Tentukan command openssl sesuai filter
        switch ($filter) {
            case 'adbe.pkcs7.detached':
            case 'adbe.pkcs7.sha1':
            case 'adbe.x509.rsa_sha1':
                $execAsn1 = 'openssl asn1parse -inform DER -in "' . $temp . '"';
                $execCms  = 'openssl cms -inform DER -in "' . $temp . '" -cmsout -print';
                break;
            default:
                $execAsn1 = 'openssl asn1parse -inform DER -in "' . $temp . '"';
                $execCms  = null;
        }
        
        $outputASN = shell_exec($execAsn1);
        $outputCMS = $execCms ? shell_exec($execCms) : null;
        
        $results['asn1'] = $outputASN;
        $results['cms']  = $outputCMS;
        
        if (preg_match('/\[HEX DUMP\]:(.+)$/', $outputASN, $m)) {
            $hex = trim($m[1]);
            $inner = hex2bin($hex);
            
            $temp2 = tempnam(sys_get_temp_dir(), 'sig_inner_');
            file_put_contents($temp2, $inner);
            
            $file = file_get_contents($temp2);
            $outputASN = shell_exec('openssl asn1parse -inform DER -in "' . $temp2 . '"');
            $outputCMS = shell_exec('openssl cms -inform DER -in "' . $temp2 . '" -cmsout -print');
            // dump($outputASN);
            
            
            $results['asn1'] = $outputASN;
            $results['cms']  = $outputCMS;
            $results['recursive'] = true;
        }
        
        return $results;
        
    }
    
    protected function binaryToPemPKCS7(string $binary): string {
        return "-----BEGIN PKCS7-----\n"
            . chunk_split(base64_encode($binary), 64, "\n")
            . "-----END PKCS7-----\n";
    }

    protected function writeTempFile(string $binary): string {
        $temp = tempnam(sys_get_temp_dir(), 'sig_');
        file_put_contents($temp, $binary);
        return $temp;
    }

    protected function parseCmsOutput(string $output): array {
        $lines = explode("\n", $output);
        $parsed = [];
        $stack = [&$parsed];
        $indentStack = [0];

        foreach ($lines as $line) {
            if (trim($line) === '') continue;

            preg_match('/^(\s*)/', $line, $m);
            $indent = strlen($m[1]);

            if (preg_match('/^\s*([^:]+):\s*(.*)$/', trim($line), $m)) {
                $key = trim($m[1]);
                $val = trim($m[2]);

                while ($indent < end($indentStack)) {
                    array_pop($stack);
                    array_pop($indentStack);
                }

                if ($val === '' || $val === '<ABSENT>' || str_ends_with($val, ':')) {
                    $stack[count($stack)-1][$key] = [];
                    $stack[] = &$stack[count($stack)-1][$key];
                    $indentStack[] = $indent;
                } else {
                    $stack[count($stack)-1][$key] = $val;
                }
            }
        }

        return $parsed;
    }

    protected function parseAsn1Output(string $output): ?string {
        $lines = explode("\n", $output);
        $patternASN = '/^\s*(\d+):d=(\d+)\s+hl=(\d+)\s+l=\s*(\d+)\s+(cons|prim):\s*([A-Z0-9 ]+)(?:\s+(.*))?$/';

        foreach ($lines as $i => $line) {
            if (preg_match($patternASN, $line, $m)) {
                if (str_contains(trim($m[6]), 'OCTET')) {
                    for ($j = $i - 1; $j >= 0; $j--) {
                        if (strpos($lines[$j], ':messageDigest') !== false) {
                            $hex = $m[7] ?? '';
                            $hex = preg_replace('/^\[HEX DUMP\]:/i', '', $hex);
                            return strtolower(trim($hex));
                        }
                    }
                }
            }
        }

        return null;
    }
    
    protected function safeCertParse(array $certParse): array {
        foreach ($certParse as $key => $value) {
            if (is_array($value)) {
                $certParse[$key] = $this->safeCertParse($value); // rekursif
            } elseif (!mb_check_encoding($value, 'UTF-8')) {
                $certParse[$key] = base64_encode($value); // ubah biner ke base64
            }
        }
        return $certParse;
    }
    
    #[Attributes\Layout('livewire.layout.verify.template')]
    public function render()
    {
        return view('livewire.app.verify.main');
    }
}
