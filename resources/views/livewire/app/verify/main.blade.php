@push('additional-title')
    - Document
@endpush

@push('verify-head-script')
    {{-- <script src="
    https://cdn.jsdelivr.net/npm/pdfjs-dist@5.4.54/wasm/openjpeg_nowasm_fallback.min.js
    "></script> --}}
@endpush

@push('verify-head-css')
    {{-- <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/pdfjs-dist@5.4.54/web/pdf_viewer.css"> --}}
    {{-- <link rel="stylesheet" href="{{ asset('vendor/pdf.js/web/pdf_viewer.css') }}"> --}}
    {{-- <link href="
    https://cdn.jsdelivr.net/npm/pdfjs-dist@5.4.54/web/pdf_viewer.min.css
    " rel="stylesheet"> --}}
@endpush

<div class="app flex-grow flex flex-col items-center">
    
    <div class="c-app px-4 py-8 w-full xl:w-3/4">
        
        
        <div class="header-pagge">
            <div class="content-header-page">
                <div class="main-header-page">
                    <div class="text-main text-2xl font-semibold">
                        <h2>Verify Document</h2>
                    </div>
                </div>
                
                <div class="additional-header-page">
                    <div class="text text-sm">
                        <p>Upload digitally signed documents to verify the validity of signatures and the documents.</p>
                    </div>
                </div>
                
            </div>
        </div>
        
        <div
            wire:ignore 
            x-data="placeholderUploadFile"
            class="wrapper-upload-placeholder mt-8 flex items-center justify-center"
            >
            <div 
                @drop.prevent="dragover = false; dropfile($event)"
                @dragover.prevent="dragover = true"
                @dragleave.prevent="dragover = false"
                @verify_pdf_done.window="verify_done"
                class="main-upload-placeholder w-3/4 h-72 border-2 border-dashed border-gray-600 bg-gray-100 rounded-xl flex items-center justify-center"
                :style="dragover ? `background-color: #d1d5db` : `` "        
            >

                <div class="content-upload-placeholder flex flex-col items-center">
                    
                    <label 
                        role="button"
                        tabindex="0"
                        for="id_uploadFileDocument" 
                        class="button-upload-placeholder px-12 py-2 bg-indigo-600 rounded-xl size-fit block shadow shadow-black/40 hover:bg-indigo-800"
                        :class="dragover ? `brightness-75` : ``"
                        >
                        <div class="content-button flex items-center justify-center gap-2 text-white">
                            <div class="icon size-8 flex items-center justify-center">
                                <i class="fas fa-upload"></i>
                            </div>
                            <div class="text text-sm">
                                <p>Select file</p>
                            </div>
                        </div>
                    </label>
                    
                    <div class="message-upload-placeholde text-center"
                        :class="dragover ? `brightness-75` : ``"
                    >
                        <div class="text text-sm text-gray-600"
                            :class="dragover ? `brightness-75` : ``">
                            <p>or drop file here</p>
                            <p class="text-xs">Supported Format: PDF (Max Limit 25 MB per document)</p>
                        </div>
                    </div>
                    <input 
                        type="file" 
                        name="file" 
                        id="id_uploadFileDocument" 
                        tabindex="-1" 
                        @change="selectfile"
                        class="sr-only text-xs placeholder:text-xs"
                        accept=".pdf"
                    >
                    
                </div>
            </div>
        </div>
        
        {{-- <div class="fixed left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 size-96 bg-black"
            wire:loading    
        >
            
        </div> --}}
        
        <div 
            wire:ignore
            class="list-verify-file mt-8"
            x-data="form_verify_file"
            @add_form_verify_file.window="add_file($event)"
            @verify_pdf_done.window="verify_file_done($event)"
            @error_pdf_validate.window="error_validate_progress"
            >
            <div 
                class="content-list-verify-file"
                
            >
                
                <section class="form-verify-file p-2 rounded-full">
                    
                    <div class="form-content-verify-file"
                        x-ref="content_verify_file"
                        >
                        
                    </div>
                    
                    <div class="progress-upload-file mt-2 h-2 rounded-full transition-all" style="width: 0; background-color: #4f46e5;" x-ref="progress_upload_file"></div>
                    
                </section>
                
                
            </div>
        </div>
        
        
        <div class="container-result-info-verify" wire:loading.class='animate-pulse'>
            
            <div class="content-result-info-verify" wire:stream='result_info_verify'>
                
                @if (! empty($listSignature))
                    
                    <div class="title-result-info flex items-center justify-between">
                        <div class="text text-2xl font-semibold">
                            <h2>Verification Result</h2>
                        </div>
                        <div class="text-time-info text-right">
                            <p class="text-xl">{{ \Carbon\Carbon::now(session()->get('timezone')) }}</p>
                            <p class="text-sm">Time displayed in the zone: {{ session()->get('timezone') }}</p>
                        </div>
                    </div>
                    
                    <div class="total-signature-info mt-4 flex items-center justify-normal size-fit bg-gray-200 rounded-md overflow-hidden">
                        <div class="icon-signature-info size-12 flex items-center justify-center bg-blue-600">
                            <div class="icon text-2xl text-white">
                                <i class="fas fa-pen-nib"></i>
                            </div>
                        </div>
                        <div class="text-signature-info px-4">
                            <div class="text">
                                <p>Number of signatures: {{ count($listSignature) }}</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="document-signature-info mt-8">
                        <div class="document-info flex items-center gap-2 rounded-t-md bg-gray-200 overflow-hidden">
                            <div class="icon size-12 flex items-center justify-center text-2xl bg-indigo-600 text-white">
                                <i class="far fa-file-lines"></i>
                            </div>
                            <div class="detail-info">
                                <div class="name-document">
                                    <div class="text">
                                        <p>{{ $file->getClientOriginalName() ?? '' }}</p>
                                    </div>
                                    <div class="md5-document text-xs text-gray-600">
                                        <p>md5: {{ $listSignature[0]['md5'] }}</p>
                                    </div>
                                    <div class="format-signature text-xs text-gray-600">
                                        <p>Format: {{ $listSignature[0]['format'] }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="h-1 bg-white"></div>
                    
                    @foreach ($listSignature as $signature)
                        
                        <div class="document-integrity-info">
                            
                            <div class="item-info flex items-center gap-2 bg-gray-200">
                                <div class="icon-item-info size-12 flex items-center justify-center bg-orange-400">
                                    <div class="icon text-2xl text-gray-800">
                                        @if ($signature['validityMessage'])
                                            <i class="fas fa-file-circle-check"></i>
                                        @else
                                            <i class="fas fa-file-circle-xmark"></i>
                                        @endif
                                    </div>
                                </div>
                                
                                <div class="detail-item-info flex-grow grid grid-cols-2">
                                    <div class="label-item-info">
                                        <div class="text">
                                            <p>Integrity</p>
                                        </div>
                                    </div>
                                    <div class="value-item-info">
                                        <div class="text">
                                            @if ($signature['validityMessage'])
                                                <p>File is valid</p>
                                            @else
                                                <p>File is invalid</p>
                                            @endif
                                            <p class="text-xs text-gray-600">Algorithm: {{ $signature['validityAlgo'] }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="item-info flex items-center gap-2 bg-gray-200">
                                <div class="icon-item-info size-12 flex items-center justify-center bg-orange-400">
                                    <div class="icon text-2xl text-gray-800">
                                        <i class="fas fa-user"></i>
                                    </div>
                                </div>
                                
                                <div class="detail-item-info flex-grow grid grid-cols-2">
                                    <div class="label-item-info">
                                        <div class="text">
                                            <p>Signer</p>
                                        </div>
                                    </div>
                                    <div class="value-item-info">
                                        <div class="text">
                                            {{ $signature['cert']['subject']['CN'] }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            @php
                                $isSelfSigned = isset($signature['cert']['issuer'], $signature['cert']['subject']) && $signature['cert']['issuer'] == $signature['cert']['subject'];
                            @endphp
                            @if ($isSelfSigned)
                            <div class="item-info flex items-center gap-2 bg-gray-200">
                                <div class="icon-item-info size-12 flex items-center justify-center bg-orange-400">
                                    <div class="icon text-2xl text-gray-800">
                                        <i class="fas fa-certificate"></i>
                                    </div>
                                </div>
                                <div class="detail-item-info flex-grow grid grid-cols-2">
                                    <div class="label-item-info">
                                        <div class="text">
                                            <p>Certificate</p>
                                        </div>
                                    </div>
                                    <div class="value-item-info">
                                        <div class="text">
                                            <p>Self-signed certificate</p>
                                            <p class="text-xs text-gray-600">Signer identity not confirmed — this certificate was issued by the signer themselves.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endif

                            @php
                                $time = $signature['signingTime'];
                                $timezone = $signature['timezone'];
                                $timezone = trim($timezone, "'");
                                
                                $timezoneOffset = str_replace("'", ":", $timezone);
                                
                                $carbonTime = \Carbon\Carbon::create($time . $timezoneOffset)->timezone(session()->get('timezone'));
                                
                            @endphp
                            <div class="item-info flex items-center gap-2 bg-gray-200">
                                <div class="icon-item-info size-12 flex items-center justify-center bg-orange-400">
                                    <div class="icon text-2xl text-gray-800">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                </div>
                                
                                <div class="detail-item-info flex-grow grid grid-cols-2">
                                    <div class="label-item-info">
                                        <div class="text">
                                            <p>Declared Time</p>
                                        </div>
                                    </div>
                                    <div class="value-item-info">
                                        <div class="text">
                                            {{ $carbonTime }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="item-info flex items-center gap-2 bg-gray-200">
                                <div class="icon-item-info size-12 flex items-center justify-center bg-orange-400">
                                    <div class="icon text-xl text-gray-800">
                                        <i class="fas fa-flag"></i>
                                    </div>
                                </div>
                                
                                <div class="detail-item-info flex-grow grid grid-cols-2">
                                    <div class="label-item-info">
                                        <div class="text">
                                            <p>Country</p>
                                        </div>
                                    </div>
                                    <div class="value-item-info">
                                        <div class="text">
                                            <p class="text-gray-600">
                                                {{ $signature['cert']['subject']['C'] ?? '-' }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="item-info flex items-center gap-2 bg-gray-200">
                                <div class="icon-item-info size-12 flex items-center justify-center bg-orange-400">
                                    <div class="icon text-2xl text-gray-800">
                                        <i class="fas fa-users"></i>
                                    </div>
                                </div>
                                
                                <div class="detail-item-info flex-grow grid grid-cols-2">
                                    <div class="label-item-info">
                                        <div class="text">
                                            <p>Organization</p>
                                        </div>
                                    </div>
                                    <div class="value-item-info">
                                        <div class="text">
                                            <p class="text-gray-600">
                                                {{ $signature['cert']['subject']['O'] ?? '-' }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                        </div>
                        
                        <div class="certificate-info">
                            
                            
                            
                        </div>
                        
                    @endforeach
                @endif
                
                
            </div>
            
        </div>
        
        
        
        
        {{-- @if ($is_found)
            
            @livewire("app.verify.show", ['id_document' => $id_document, 'lazy' => true])
            
        @else
            
        
        @endif
         --}}
        
        
        
        
        
        
        {{-- @include("livewire.app.verify.not-found") --}}
        
        
    </div>
    
</div>


@once
    @push('verify-body-script')
        <script data-navigate-once="true">
            
            console.log("Tes");
            is_verifying = false;
            
        </script>
        
        <script data-navigate-once="true">
            
            Alpine.data('placeholderUploadFile', () => {
                const ACCEPT_TYPE = @json($acceptType);
                const LIMIT_FILE = @json($limitFile);
                const LIMIT_SIZE = @json($limitSize);
                return {
                    
                    dragover: false,
                    
                    dropfile($event) {
                        if (! $event.dataTransfer.items) return
                        const dataTransfer = $event.dataTransfer;
                        const listFiles = dataTransfer.files;
                        
                        if (! listFiles && listFiles.length) return;
                        if (is_verifying) {
                            this.dispatchNotify(
                                'danger',
                                'Wait after verify this document',
                                ``
                            );
                            return;
                        }
                        
                        let count = 1;
                        for (const item of listFiles) {
                            if (count > LIMIT_FILE) return;
                            if (! item instanceof File) return;

                            if (! ACCEPT_TYPE.includes(item.type)) {
                                this.dispatchNotify(
                                    'danger',
                                    'Unsupported File Type',
                                    `The file "${item.name}" (${item.type}) is not allowed. Only PDF files are supported.`
                                );   
                                continue;
                            }
                            
                            if (item.size > LIMIT_SIZE) {
                                this.dispatchNotify(
                                    'danger',
                                    'File is to big',
                                    `The file "${item.name}" is not allowed.`
                                );
                                continue;
                            }
                            count++;
                            this.$dispatch('add_form_verify_file', {
                                file: item,
                            });
                            
                            // this.dispatchNewFile(item);
                        }
                    },
                    
                    selectfile($event) {
                        const input = $event.target;
                        const listFiles = input.files;
                        
                        if (! listFiles && listFiles.length) return;
                        if (is_verifying) {
                            this.dispatchNotify(
                                'danger',
                                'Wait after verify this document',
                                ``
                            );
                            return;
                        }
                        
                        let count = 1;
                        for (const item of listFiles) {
                            if (count > LIMIT_FILE) return;
                            if (! (item instanceof File)) continue;
                            
                            
                            if (! ACCEPT_TYPE.includes(item.type)) {
                                this.dispatchNotify(
                                    'danger',
                                    'Unsupported File Type',
                                    `The file "${item.name}" (${item.type}) is not allowed. Only PDF files are supported.`
                                );
                                continue;
                            }
                            if (item.size > LIMIT_SIZE) {
                                this.dispatchNotify(
                                    'danger',
                                    'File is to big',
                                    `The file "${item.name}" is not allowed.`
                                );
                                continue;
                            }
                            
                            count++;
                            this.$dispatch('add_form_verify_file', {
                                file: item,
                            });
                            // this.dispatchNewFile(item);
                        }
                    },
                    
                    dispatchNewFile(file) {
                        
                        if (! (file instanceof File)) {
                            console.warn('Invalid event');
                            return;
                        }
                        
                        const tokenUpload = generateClientToken(24);
                        const tokenResumable = `resumable_${generateClientToken(24)}`;
                        const data = {
                            tokenUpload: tokenUpload,
                            tokenResumable: tokenResumable,
                            newFile: file,
                        };
                        
                        const newToken = {
                            tokenUpload: tokenUpload,
                            tokenResumable: tokenResumable,
                        }
                        
                        // Livewire.dispatch('create_token_upload_file', {data: newToken})
                        // this.$dispatch('newfileadded', data);
                    },
                    
                    verify_done() {
                        is_verifying = false;
                    },
                    
                    
                    dispatchNotify($variant = 'info', $title, $message) {
                        this.$dispatch('customnotify', { 
                            variant: $variant, 
                            title: $title,  
                            message: $message, 
                        });
                    }
                    
                }
            });
            
            
        </script>
        
        <script data-navigate-once="true">
            
            Alpine.data('form_verify_file', () => {
                
                return {
                    file: null,
                    
                    add_file($e) {
                        const file = $e?.detail?.file;
                        if (!file || ! (file instanceof File)) return;
                        
                        this.file = file;
                        const name = file.name;
                        
                        let wrapper = document.createElement('div');
                        wrapper.classList.add('detail-file', 'grid', 'grid-cols-3', 'items-center');
                        wrapper.innerHTML = `
                            <div class="name-file">
                                <p>${file.name}</p>
                            </div>
                            <div class="result-check text-sm">
                                <p x-ref="status_message">Pending Verification</p>
                            </div>
                            <div class="action-file flex items-center justify-end">
                                <button
                                    type="submit"
                                    @click='submit()'
                                    wire:loading.attr='disabled'
                                    x-ref="submit_button"
                                    class="action-submit-button px-12 py-2 bg-indigo-600 rounded-xl size-fit block shadow shadow-black/40 enabled:hover:bg-indigo-800 disabled:brightness-110"
                                >
                                    <div class="content-action-button text-white text-sm">
                                        <p>Verify</p>
                                    </div>
                                </button>
                            </div>
                        `;
                        
                        
                        const dataTransfer = new DataTransfer();
                        dataTransfer.items.add(file)
                        
                        // this.$refs.hidden_input.files = dataTransfer.files;
                        
                        this.$refs.content_verify_file.innerHTML = '';
                        this.$refs.content_verify_file.appendChild(wrapper);
                        this.$refs.progress_upload_file.style.width=`0`
                        this.$wire.cancelUpload('file');
                    },
                    
                    submit() {
                        if (! this.file || ! (this.file instanceof File)) return;
                        
                        const self = this;
                        
                        this.$wire.upload('file', this.file, 
                            (uploadedFileName) => { // success
                                // backgroundColor 
                                self.$refs.progress_upload_file.style.backgroundColor=`#16a34a`
                                self.$refs.status_message.innerHTML = 'Verifying...'
                                self.$wire.verify();
                            },
                            () => { // error
                                self.$refs.progress_upload_file.style.backgroundColor=`#dc2626`
                                is_verifying = false;
                            },
                            (event) => {
                                is_verifying = true;
                                
                                const progress = event.detail.progress;
                                self.$refs.progress_upload_file.style.width=`${progress}%`
                                self.$refs.progress_upload_file.style.backgroundColor=`#4f46e5`
                                
                                self.$refs.status_message.innerHTML = 'Upload...'
                                // progress
                            },
                            () => {
                                console.log('cancel');
                                self.$refs.progress_upload_file.style.backgroundColor=`#dc2626`
                            }
                        )
                    },
                    
                    verify_file_done($e) {
                        console.log($e);
                        this.file = null;
                        this.$refs.submit_button.remove();
                        
                        if ($e?.detail[0]?.status) {
                            this.$refs.status_message.innerHTML = 'Verifying Successfully, scroll to check detail'
                            this.$refs.status_message.style.color = '#16a34a'
                        }
                        
                        if ($e?.detail[0]?.error) {
                            this.$refs.status_message.innerHTML = $e?.detail[0]?.error
                            this.$refs.status_message.style.color = '#dc2626'
                        }
                        
                    },
                    
                    error_validate_progress() {
                        this.$refs.progress_upload_file.style.backgroundColor=`#dc2626`
                        this.$refs.status_message.innerHTML = 'Unsupported signature type'
                        this.$refs.status_message.style.color = '#dc2626'
                    }
                }
                
            });
            
        </script>
        
        @vite("resources/js/pdf-viewer.js")
    @endpush
@endonce