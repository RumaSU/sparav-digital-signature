<div
    x-data="audit_document"
    class="my-8 p-4 rounded-lg"
>
    
    
    
    
    
    
    <div class="main-info-audit">
        <div class="header-main-info-audit flex items-center justify-between border-b border-b-gray-400 pb-2">
            <div class="title-info-audit ">
                <div class="text-title text-2xl font-semibold">
                    <p>Document Information</p>
                </div>
            </div>
            
            @if ($can_view_audit)
                <div class="view-audit-document">
                    <a href="{{ route('app.documents.audit', ['id' => $id_document]) }}" 
                        class="block bg-blue-600 text-white px-4 py-1.5 rounded-lg"
                        target="_blank" rel="noopener noreferrer"
                        >
                        <div class="text-view text-sm">
                            <p>View Audit</p>
                        </div>
                    </a>
                </div>
            @endif
        </div>
        
        <div class="icon-info flex items-center justify-center mt-6">
            <div class="icon text-8xl size-28 flex items-center justify-center">
                @if ($signed)
                    <i class="text-green-600 fas fa-circle-check"></i>
                @else
                    <i class="text-red-600 fas fa-circle-check"></i>
                @endif
            </div>
        </div>
        
        <div class="info-document mt-6 text-sm">
            
            <div class="main-info-document grid lg:grid-cols-2 items-center gap-2">
                <div class="name-document">
                    <div class="text">
                        <p>Document: </p>
                    </div>
                    <div class="text">
                        <p>{{ $documentName }}</p>
                    </div>
                </div>
                
                <div class="status-document">
                    <div class="text">
                        <p>Status:</p>
                    </div>
                    <div class="size-fit">
                        {!! $this->statusElement !!}
                    </div>
                </div>
                
                <div class="name-document">
                    <div class="text">
                        <p>Page Count: </p>
                    </div>
                    <div class="text">
                        <p>{{ $pageCount }}</p>
                    </div>
                </div>
                
                <div class="status-document">
                    <div class="text">
                        <p>File Size:</p>
                    </div>
                    <div class="text">
                        <p>{{ $fileSize }}</p>
                    </div>
                </div>
                
            </div>
            
            <div class="info-signer mt-6 grid lg:grid-cols-2  gap-2">
                
                <div class="name-document">
                    <div class="text">
                        <p>Certificate Location: </p>
                    </div>
                    <div class="text">
                        <p>{{ $certificate->country_name }} / {{ $certificate->state_or_province_name }}</p>
                    </div>
                </div>
                
                <div class="status-document">
                    <div class="text">
                        <p>Signer:</p>
                    </div>
                    <div class="text">
                        <p>{{ $certificate->common_name }}</p>
                    </div>
                </div>
                
            </div>
            
            
            <div class="time-information grid lg:grid-cols-2 items-center mt-6  gap-2">
                
                <div class="date-scan">
                    <div class="label">
                        <p>Date Scan</p>
                    </div>
                    <div class="value flex items-center gap-2">
                        <div class="icon text-gray-600">
                            <i class="far fa-calendar-days"></i>
                        </div>
                        <div class="text">
                            <p>{{ \Carbon\Carbon::now()->timezone(session()->get('timezone')) }}</p>
                        </div>
                    </div>
                </div>
                
                <div class="date-of-signing">
                    <div class="label">
                        <p>Date of Signing</p>
                    </div>
                    <div class="value flex items-center gap-2">
                        <div class="icon text-gray-600">
                            <i class="far fa-calendar-days"></i>
                        </div>
                        <div class="text">
                            <p>{{ \Carbon\Carbon::now()->timezone(session()->get('timezone')) }}</p>
                        </div>
                    </div>
                </div>
                
            </div>
            
        </div>
        
        
        {{-- <div class="info-document mt-6 text-sm space-y-1" wire:ignore wire:stream='mainInfoAudit'>
            @for ($i = 0; $i < 5; $i++)
                @include('livewire.app.audit.component.skeleton')
            @endfor
        </div> --}}
        
    </div>
    
    {{-- <div class="audit-info-signed mt-6">
        <div class="header-info-signed">
            <div class="title-info-audit border-b border-b-gray-400 flex items-center gap-2">
                <div class="text-title text-2xl font-semibold">
                    <p>Signed Information</p>
                </div>
            </div>
            
        </div>
        
        <div class="info-signed mt-6 text-sm space-y-1" wire:ignore wire:stream='signedInfo'>
            @for ($i = 0; $i < 5; $i++)
                @include('livewire.app.audit.component.skeleton')
            @endfor
        </div>
        
        
        <div class="info-signed-certificate ml-4 mt-8" wire:ignore wire:stream='signedCertificateInfo'>
            @include('livewire.app.audit.component.skeleton')
        </div>
        
    </div> --}}
    
</div>


@once
    
    @push('audit-body-script')
        
        @script
            
            <script type="module" data-navigate-once="true">
                
                Alpine.data('audit_document', () => {
                    
                    return {
                        init() {
                            console.log('view audit document');
                            // Livewire.dispatch('Stream-Audit-Main-Info');
                            // Livewire.dispatch('Stream-Audit-Signed-Info');
                        }
                    };
                    
                });
                
            </script>
            
        @endscript
        
    @endpush
    
@endonce

