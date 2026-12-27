<?php

namespace App\Livewire\App\Verify;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Attributes;
use Livewire\WithFileUploads;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

use Smalot\PdfParser\Parser;

use phpseclib3\File\ASN1;
use phpseclib3\File\ASN1\Element;
use phpseclib3\File\ASN1\Maps;
use phpseclib3\File\ASN1\Maps\Certificate;
use phpseclib3\File\ASN1\Maps\Attributes as phpsecAttributes;
use phpseclib3\File\X509;
use phpseclib3\File\ANSI;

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
    
    // dump($this->file->getClientOriginalName());
    $pdfContent = file_get_contents($this->file->getPathname());
    $this->listSignature = []; // selalu ada
    
    if ($pdfContent === false) {
        $this->dispatch('verify_pdf_done', [
            'status' => false,
            'error' => 'Failed to read PDF file',
            // 'signatures' => $this->listSignature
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
                // 'signatures' => $this->listSignature
            ]);
            return;
        }
    } else {
        // PDF tanpa signature → dispatch aman
        $this->dispatch('verify_pdf_done', [
            'status' => false,
            'error' => 'PDF has no signature',
            // 'signatures' => $this->listSignature
        ]);
        return;
    }
    
    // Jika signature ditemukan
    $this->dispatch('verify_pdf_done', [
        'status' => !empty($this->listSignature),
        // 'signatures' => $this->listSignature
    ]);
    
    
    
    
    // try {
    //     $pdfContent = file_get_contents($this->file->getPathname());
    //     if ($pdfContent === false) {
    //         throw new \Exception("Gagal membaca file PDF");
    //     }
        
    //     $this->fileContent = $pdfContent;
    //     $posByteRange = strpos($pdfContent, '/ByteRange');
        
    //     if ($posByteRange !== false) {
    //         $this->foundByteRange();
    //     } else {
    //         $this->listSignature = [];
    //         $this->dispatch('verify_pdf_done', [
    //             'status' => false,
    //             'error' => 'PDF tidak mengandung /ByteRange',
    //             'signatures' => $this->listSignature
    //         ]);
    //         return;
    //     }
        
    //     $this->dispatch('verify_pdf_done', [
    //         'status' => !empty($this->listSignature),
    //         // 'signatures' => $this->listSignature
    //     ]);
        
    // } catch (\Throwable $e) {
    //     Log::error('Error verify PDF: '.$e->getMessage());
    //     $this->dispatch('verify_pdf_done', [
    //         'status' => false,
    //         'error' => $e->getMessage()
    //     ]);
    // }
    
    
    // $pdfContent = file_get_contents($this->file->getPathname());
    // $posByteRange = strpos($pdfContent, '/ByteRange');
    // if ($posByteRange !== false) {
    //     $this->fileContent = $pdfContent;
    //     try {
    //         $this->foundByteRange();
    //     } catch (\Throwable $e) {
    //         Log::error($e);
    //         $this->dispatch('verify_pdf_done', [
    //             'status' => false,
    //             'error' => $e->getMessage(),
    //         ]);
    //     }
    //     // return null;
    // }
    
    // // $this->fileContent = $pdfContent;
    
    // $random = Str::random('32');
    // $path = Storage::disk('local')->path("test/raw-{$random}.txt");
    
    // file_put_contents($path, $pdfContent);
    
    // // $this->foundByteRange();
    // // if (! empty($this->listSignature)) {
    // //     $this->dispatch('verify_pdf_done');
    // //     return $this->streamOutputResult();
    // // }
    
    // // dump($this->listSignature);
    
    
    // $this->dispatch('verify_pdf_done', [
    //     'status' => ! empty($this->listSignature)
    // ]);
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
                        
                    case 'adbe.x509.rsa_sha1':
                        $this->validate_x509_rsa_sha1($content, $pdfContent);
                        break;
                        
                    default:
                        $result = $this->validate_pkcs7_detached($content, $pdfContent);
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
    
    
    
    // $pdfContent = $this->fileContent;
    // $this->fileContent = null;
    
    // $listContent = $this->parsePdfObjects($pdfContent);
    
    // if (! is_array($listContent)) {
    //     $this->dispatch('error_pdf_validate');
    //     $this->notify('danger', $listContent, '');
    //     return;
    // }
    
    // $listSignature = [];
    
    // foreach ($listContent as $content) {
    //     // $binary = hex2bin($content['content']);
    //     $result = null;
    //     switch($content['filter']) {
    //         case 'adbe.pkcs7.detached':
    //             $result = $this->validate_pkcs7_detached($content, $pdfContent);
    //             break;
            
    //         case 'adbe.x509.rsa_sha1':
    //             $this->validate_x509_rsa_sha1($content, $pdfContent);
    //             break;
                
    //         default:
    //             $result = $this->validate_pkcs7_detached($content, $pdfContent);
    //             break;
    //     }
        
        
    //     $listSignature[] = $result;
    // }
    
    // $this->listSignature = $listSignature;
    
}

protected function streamOutputResult() {
    
    
    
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
    
    // Ambil algoritma digest dari CMS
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
    
    // $expectedLen = $content['byterange'][1] + $content['byterange'][3];
    // $actualLen = strlen($dataToHash);

    // dump([
    //     'expected_len' => $expectedLen,
    //     'actual_len' => $actualLen,
    //     'diff' => $actualLen - $expectedLen,
    //     'last_bytes' => bin2hex(substr($dataToHash, -5))
    // ]);
    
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
        // 'cert'            => base64_encode(json_encode($certParse))
    ];
}
    
    protected function validate_x509_rsa_sha1(array $content, string $pdfContent) {
        
        $signature = hex2bin($content['content']);
        $certPase = null;
        $certPem = null;
        $certRes = null;
        
        if (! empty($content['cert'])) {
            
            $certBin = preg_match('/^[0-9A-Fa-f]+$/', $content['cert'])
                ? hex2bin($content['cert'])
                : $content['cert'];
            
            $temp2 = tempnam(sys_get_temp_dir(), '_sig_x509');
            file_put_contents($temp2, $certBin);
                
            $exec = shell_exec("openssl x509 -inform DER -in {$temp2} -noout -text");
            
            // $certPem = "-----BEGIN CERTIFICATE-----\n"
            //     . chunk_split(base64_encode($certBin), 64, "\n")
            //     . "-----END CERTIFICATE-----\n";
            
            // // // $certRes = openssl_x509_read($certPem);
            
            // $certParse = openssl_x509_parse($certPem);
        }
        
        // dump($certPem, $certParse, $certRes);
        
        
        
        // $tempFile = $this->writeTempFile($binary);
            
        // $cert = [];
        // openssl_pkcs7_read($pem, $cert);
        // $certParse = openssl_x509_parse($cert[0] ?? '');
        
        // $outputASN = shell_exec("openssl asn1parse -inform DER -in \"$tempFile\"");
        // $outputCMS = shell_exec("openssl cms -inform DER -in \"$tempFile\" -cmsout -print");
            
        // $parsedCMS = $this->parseCmsOutput($outputCMS);
        // $messageDigest = $this->parseAsn1Output($outputASN);
        
        // // Ambil algoritma digest dari CMS
        // $algo = $parsedCMS['CMS_ContentInfo']['d.signedData']['digestAlgorithms']['algorithm'] ?? null;
        // $algo = $algo ? explode(' ', $algo)[0] : null;
        
        // // Validasi hash
        // $dataToHash = substr($pdfContent, $content['byterange'][0], $content['byterange'][1])
        //             . substr($pdfContent, $content['byterange'][2], $content['byterange'][3]);
        
        // $hash = $algo ? hash($algo, $dataToHash) : null;
        // $hash_valid = $hash && $messageDigest
        //     ? hash_equals($messageDigest, $hash)
        //     : false;
        
        // return [
        //     'messageDigest'   => $messageDigest,
        //     'messageCheck'    => $hash,
        //     'validityMessage' => $hash_valid,
        //     'cert'            => $certParse
        // ];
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
        
        // Eksekusi pertama
        $outputASN = shell_exec($execAsn1);
        $outputCMS = $execCms ? shell_exec($execCms) : null;
        
        // dump($outputASN);
        
        $results['asn1'] = $outputASN;
        $results['cms']  = $outputCMS;
        
        // Jika hasil asn1 hanya OCTET STRING, parse ulang recursive
        if (preg_match('/\[HEX DUMP\]:(.+)$/', $outputASN, $m)) {
            $hex = trim($m[1]);
            $inner = hex2bin($hex);
            
            $temp2 = tempnam(sys_get_temp_dir(), 'sig_inner_');
            file_put_contents($temp2, $inner);
            
            $file = file_get_contents($temp2);
            // dump($file);
            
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
    
    protected function extractSignature() {
        
    }
    
    protected function notFoundSignature() {
        // return dump('Signature not found');
        
    }
    
    protected function documentVerified() {
        
    }
    
    protected function documentUnverified() {
        
        
        
        return;
    }
    
    
    #[Attributes\Layout('livewire.layout.verify.template')]
    public function render()
    {
        return view('livewire.app.verify.main');
    }
}
