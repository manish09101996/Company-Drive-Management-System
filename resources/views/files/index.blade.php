@extends('layouts.app')

@section('title', $currentFolder ? $currentFolder->name : 'Company Drive')

@section('content')
<style>
    .folder-card {
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .folder-card:hover {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08) !important;
    }
    .folder-file-row {
        transition: background-color 0.12s ease;
    }
    .folder-file-row:hover {
        background-color: #f1f5f9;
    }
    .folder-files-container {
        font-size: 0.85rem;
    }
</style>

<!-- Header & Breadcrumbs -->
<div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center justify-content-between gap-3 mb-3 mb-md-4">
    <div style="min-width: 0;">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item">
                    <a href="{{ route('drive.index') }}" class="text-decoration-none">
                        <i class="bi bi-hdd-network-fill me-1 text-primary"></i> Company Drive
                    </a>
                </li>
                @foreach($breadcrumbs as $crumb)
                    @if($loop->last)
                        <li class="breadcrumb-item active fw-semibold text-dark" aria-current="page">{{ $crumb['name'] }}</li>
                    @else
                        <li class="breadcrumb-item">
                            <a href="{{ route('drive.index', $crumb['uuid']) }}" class="text-decoration-none">{{ $crumb['name'] }}</a>
                        </li>
                    @endif
                @endforeach
            </ol>
        </nav>
        <h4 class="fw-bold mb-0 text-wrap-anywhere">
            @if($currentFolder)
                <i class="bi bi-folder2-open me-2" style="color: {{ $currentFolder->color }}"></i>{{ $currentFolder->name }}
            @else
                <i class="bi bi-folder-fill me-2 text-primary"></i>Root Storage
            @endif
        </h4>
    </div>

    <!-- Quick Actions -->
    <div class="d-flex flex-wrap gap-2">
        @if(auth()->user()->isSuperAdmin())
        <a href="{{ route('imports.index') }}" class="btn btn-dark btn-sm btn-md-normal d-inline-flex align-items-center justify-content-center gap-1 shadow-sm flex-grow-1 flex-sm-grow-0">
            <i class="bi bi-box-arrow-in-down"></i> <span>Import Takeout ZIP</span>
        </a>
        @endif
        @if(auth()->user()->isSuperAdmin())
        <button class="btn btn-outline-primary btn-sm d-inline-flex align-items-center justify-content-center gap-1 flex-grow-1 flex-sm-grow-0" data-bs-toggle="modal" data-bs-target="#newFolderModal">
            <i class="bi bi-folder-plus"></i> <span>New Folder</span>
        </button>
        <button class="btn btn-primary btn-sm d-inline-flex align-items-center justify-content-center gap-1 shadow-sm flex-grow-1 flex-sm-grow-0" data-bs-toggle="modal" data-bs-target="#uploadFileModal">
            <i class="bi bi-cloud-arrow-up"></i> <span>Upload Files</span>
        </button>
        @else
            @if($currentFolder)
            <button class="btn btn-outline-primary btn-sm d-inline-flex align-items-center justify-content-center gap-1 flex-grow-1 flex-sm-grow-0" data-bs-toggle="modal" data-bs-target="#newFolderModal">
                <i class="bi bi-folder-plus"></i> <span>New Folder</span>
            </button>
            <button class="btn btn-primary btn-sm d-inline-flex align-items-center justify-content-center gap-1 shadow-sm flex-grow-1 flex-sm-grow-0" data-bs-toggle="modal" data-bs-target="#uploadFileModal">
                <i class="bi bi-cloud-arrow-up"></i> <span>Upload Files</span>
            </button>
            @endif
        @endif
    </div>
</div>

@if(!$currentFolder && !auth()->user()->isSuperAdmin())
<div class="card border border-primary-subtle p-3 mb-3 mb-md-4 shadow-sm rounded-3">
    <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-2 gap-md-3">
        <div class="d-flex align-items-start align-items-md-center gap-2 gap-md-3 w-100" style="min-width: 0;">
            <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px;">
                <i class="bi bi-shield-lock-fill fs-5"></i>
            </div>
            <div style="min-width: 0; flex: 1 1 auto;">
                <div class="fw-bold text-dark fs-6 text-wrap-anywhere">Welcome, {{ auth()->user()->name }}</div>
                <div class="d-md-none mt-1 mb-1">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                        <i class="bi bi-person-check-fill me-1"></i>Private Workspace
                    </span>
                </div>
                <p class="text-muted small mb-0" style="line-height: 1.4;">You have dedicated private access to your assigned company folder below. All documents within your workspace are secured.</p>
            </div>
        </div>
        <span class="d-none d-md-inline-flex align-items-center badge bg-primary-subtle text-primary border border-primary px-3 py-2 flex-shrink-0">
            <i class="bi bi-person-check-fill me-1"></i>Private Workspace
        </span>
    </div>
</div>
@endif

<!-- Search & Filter Bar -->
<div class="card mb-3 mb-md-4 p-2 p-md-3">
    <form action="{{ $currentFolder ? route('drive.index', $currentFolder->uuid) : route('drive.index') }}" method="GET" class="row g-2 align-items-center">
        <div class="col-12 col-md-5">
            <div class="input-group">
                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-search"></i></span>
                <input type="text" name="search" class="form-control border-start-0" placeholder="Search files & folders..." value="{{ request('search') }}">
            </div>
        </div>
        <div class="col-6 col-md-3">
            <select name="type" class="form-select" onchange="this.form.submit()">
                <option value="">All Types</option>
                <option value="documents" {{ request('type') == 'documents' ? 'selected' : '' }}>Documents</option>
                <option value="images" {{ request('type') == 'images' ? 'selected' : '' }}>Images</option>
                <option value="archives" {{ request('type') == 'archives' ? 'selected' : '' }}>Archives (ZIP)</option>
                <option value="media" {{ request('type') == 'media' ? 'selected' : '' }}>Audio / Video</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select name="sort" class="form-select" onchange="this.form.submit()">
                <option value="name" {{ request('sort') == 'name' ? 'selected' : '' }}>Name</option>
                <option value="created_at" {{ request('sort') == 'created_at' ? 'selected' : '' }}>Date</option>
                <option value="size_bytes" {{ request('sort') == 'size_bytes' ? 'selected' : '' }}>Size</option>
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-dark w-100">Filter</button>
            @if(request()->hasAny(['search', 'type', 'sort']))
                <a href="{{ $currentFolder ? route('drive.index', $currentFolder->uuid) : route('drive.index') }}" class="btn btn-outline-secondary" title="Reset Filters"><i class="bi bi-x-lg"></i></a>
            @endif
        </div>
    </form>
</div>

<!-- Search Results Notice -->
@if(request()->filled('search'))
<div class="alert alert-info d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-2 mb-3 mb-md-4 shadow-sm" role="alert">
    <div class="small text-wrap-anywhere">
        <i class="bi bi-search me-1 text-primary"></i>
        <span>
            Search results for <strong>"{{ request('search') }}"</strong>: found 
            <strong>{{ $files->count() }} {{ \Illuminate\Support\Str::plural('file', $files->count()) }}</strong>
            and <strong>{{ $folders->count() }} {{ \Illuminate\Support\Str::plural('folder', $folders->count()) }}</strong>
            @if($currentFolder)
                within <strong>{{ $currentFolder->name }}</strong>
            @else
                across the entire Company Drive
            @endif
        </span>
    </div>
    <a href="{{ $currentFolder ? route('drive.index', $currentFolder->uuid) : route('drive.index') }}" class="btn btn-sm btn-outline-secondary flex-shrink-0">
        <i class="bi bi-x-circle me-1"></i> Clear Search
    </a>
</div>
@endif

<!-- Folders Section -->
@if($folders->count() > 0)
<div class="mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="text-uppercase text-muted fw-semibold small mb-0">Folders ({{ $folders->count() }})</h6>
        <div class="d-flex align-items-center gap-2">
            <span class="text-muted small d-none d-md-inline" style="font-size: 0.75rem;"><i class="bi bi-files me-1"></i>Direct files preview enabled</span>
            <div class="btn-group btn-group-sm border rounded bg-white shadow-xs" role="group" aria-label="View toggle">
                <button type="button" class="btn btn-sm btn-outline-secondary border-0 px-2" id="btnGridView" onclick="setDriveView('grid')" title="Grid View (Cards)">
                    <i class="bi bi-grid-fill me-1"></i>Grid
                </button>
                <button type="button" class="btn btn-sm btn-primary active px-2" id="btnListView" onclick="setDriveView('list')" title="List View (Table)">
                    <i class="bi bi-list-ul me-1"></i>List
                </button>
            </div>
        </div>
    </div>
    <div id="foldersGridView" class="row g-3 d-none">
        @foreach($folders as $folder)
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card h-100 shadow-sm border hover-shadow folder-card" style="border-left: 4px solid {{ $folder->color }} !important;">
                <!-- Header -->
                <div class="card-header bg-white border-bottom py-2 px-3 d-flex align-items-center justify-content-between gap-2" style="min-width: 0;">
                    <div class="d-flex align-items-center gap-2 me-1" style="min-width: 0; flex: 1 1 auto;">
                        <i class="bi bi-folder-fill fs-4 flex-shrink-0" style="color: {{ $folder->color }}"></i>
                        <a href="{{ route('drive.index', $folder->uuid) }}" class="fw-bold text-dark text-truncate text-decoration-none d-block" style="min-width: 0;" title="{{ $folder->name }}">
                            {{ $folder->name }}
                        </a>
                    </div>
                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                        @php
                            $subCount = $folder->children_count ?? $folder->children()->count();
                            $fileCount = $folder->files->count();
                        @endphp
                        @if($subCount > 0 && $fileCount > 0)
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle small" style="font-size: 0.7rem;">
                                {{ $subCount }} {{ \Illuminate\Support\Str::plural('folder', $subCount) }}, {{ $fileCount }} {{ \Illuminate\Support\Str::plural('file', $fileCount) }}
                            </span>
                        @elseif($subCount > 0)
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle small" style="font-size: 0.7rem;">
                                <i class="bi bi-folder2 me-1"></i>{{ $subCount }} {{ \Illuminate\Support\Str::plural('folder', $subCount) }}
                            </span>
                        @else
                            <span class="badge bg-light text-secondary border small" style="font-size: 0.7rem;">
                                {{ $fileCount }} {{ \Illuminate\Support\Str::plural('file', $fileCount) }}
                            </span>
                        @endif
                    <div class="dropdown">
                        <button class="btn btn-sm btn-light border-0" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li>
                                <a class="dropdown-item" href="{{ route('drive.index', $folder->uuid) }}">
                                    <i class="bi bi-folder2-open me-2 text-primary"></i>Open Folder
                                </a>
                            </li>
                            @can('update', $folder)
                            <li>
                                <button class="dropdown-item" onclick="openRenameModal('folder', {{ $folder->id }}, '{{ addslashes($folder->name) }}')">
                                    <i class="bi bi-pencil me-2 text-warning"></i>Rename
                                </button>
                            </li>
                            <li>
                                <button class="dropdown-item" onclick="openMoveModal('folder', {{ $folder->id }}, '{{ addslashes($folder->name) }}')">
                                    <i class="bi bi-folder-symlink me-2 text-info"></i>Move
                                </button>
                            </li>
                            @endcan
                            @can('share', $folder)
                            <li>
                                <button class="dropdown-item" onclick="openShareModal('folder', {{ $folder->id }}, '{{ addslashes($folder->name) }}')">
                                    <i class="bi bi-share me-2 text-success"></i>Share & Permissions
                                </button>
                            </li>
                            @endcan
                            @can('delete', $folder)
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="{{ route('folders.destroy', $folder->id) }}" method="POST" onsubmit="return confirm('Move folder \'{{ $folder->name }}\' and its contents to Recycle Bin?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-trash3 me-2"></i>Delete Folder
                                    </button>
                                </form>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Direct Files Preview Inside Folder Card -->
            <div class="card-body p-2 d-flex flex-column justify-content-between">
                @if($folder->files->count() > 0)
                    <div class="folder-files-container">
                        @php
                            $previewLimit = 4;
                            $visibleFiles = $folder->files->take($previewLimit);
                            $remainingFiles = $folder->files->slice($previewLimit);
                        @endphp

                        {{-- First 3-4 files directly visible --}}
                        @foreach($visibleFiles as $file)
                        @php
                            $isSharedPublic = $file->hasActivePublicShare();
                            $shareUrl = $isSharedPublic ? $file->shareLink->public_url : '';
                        @endphp
                        <div class="folder-file-row d-flex align-items-center justify-content-between gap-1 p-1 px-2 rounded mb-1" style="min-width: 0;">
                            <div class="d-flex align-items-center gap-2 me-1" style="min-width: 0; flex: 1 1 auto;">
                                <i class="bi {{ $file->icon_class }} fs-5 flex-shrink-0"></i>
                                <div style="min-width: 0; flex: 1 1 auto;">
                                    <a href="javascript:void(0)" 
                                       onclick="openPreviewModal('{{ addslashes($file->name) }}', '{{ route('files.preview', $file->id) }}', '{{ $file->effective_mime_type }}', '{{ route('files.download', $file->id) }}', {{ (int)$file->size_bytes }}, '{{ $file->formatted_size }}', {{ $file->id }}, {{ auth()->user()->can('share', $file) ? 'true' : 'false' }}, '{{ $shareUrl }}')" 
                                       class="text-dark fw-semibold small text-decoration-none text-truncate d-block" 
                                       title="View / Preview: {{ $file->name }}">
                                        {{ $file->name }}
                                    </a>
                                    <div class="text-muted font-monospace" style="font-size: 0.68rem;">
                                        {{ $file->formatted_size }}
                                        @if($isSharedPublic)
                                            <i class="bi bi-globe2 text-success ms-1" title="Public link enabled"></i>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-0 flex-shrink-0">
                                <a href="javascript:void(0)" 
                                   onclick="openPreviewModal('{{ addslashes($file->name) }}', '{{ route('files.preview', $file->id) }}', '{{ $file->effective_mime_type }}', '{{ route('files.download', $file->id) }}', {{ (int)$file->size_bytes }}, '{{ $file->formatted_size }}', {{ $file->id }}, {{ auth()->user()->can('share', $file) ? 'true' : 'false' }}, '{{ $shareUrl }}')" 
                                   class="btn btn-sm btn-link text-primary p-1" 
                                   title="View / Preview">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @if($isSharedPublic)
                                <button type="button"
                                        class="btn btn-sm btn-link text-success p-1"
                                        onclick="copyShareUrl('{{ $shareUrl }}', this)"
                                        title="Copy Public Link">
                                    <i class="bi bi-link-45deg"></i>
                                </button>
                                @endif
                                @can('share', $file)
                                <button type="button"
                                        class="btn btn-sm btn-link text-success p-1"
                                        onclick="openShareModal('file', {{ $file->id }}, '{{ addslashes($file->name) }}')"
                                        title="Share File">
                                    <i class="bi bi-share"></i>
                                </button>
                                @endcan
                                <a href="{{ route('files.download', $file->id) }}" 
                                   class="btn btn-sm btn-link text-secondary p-1" 
                                   title="Download File">
                                    <i class="bi bi-download"></i>
                                </a>
                            </div>
                        </div>
                        @endforeach

                        {{-- Collapsible remaining files if > 4 --}}
                        @if($remainingFiles->count() > 0)
                        <div class="collapse" id="collapseFolder-{{ $folder->id }}">
                            @foreach($remainingFiles as $file)
                            @php
                                $isSharedPublic = $file->hasActivePublicShare();
                                $shareUrl = $isSharedPublic ? $file->shareLink->public_url : '';
                            @endphp
                            <div class="folder-file-row d-flex align-items-center justify-content-between gap-1 p-1 px-2 rounded mb-1" style="min-width: 0;">
                                <div class="d-flex align-items-center gap-2 me-1" style="min-width: 0; flex: 1 1 auto;">
                                    <i class="bi {{ $file->icon_class }} fs-5 flex-shrink-0"></i>
                                    <div style="min-width: 0; flex: 1 1 auto;">
                                        <a href="javascript:void(0)" 
                                           onclick="openPreviewModal('{{ addslashes($file->name) }}', '{{ route('files.preview', $file->id) }}', '{{ $file->effective_mime_type }}', '{{ route('files.download', $file->id) }}', {{ (int)$file->size_bytes }}, '{{ $file->formatted_size }}', {{ $file->id }}, {{ auth()->user()->can('share', $file) ? 'true' : 'false' }}, '{{ $shareUrl }}')" 
                                           class="text-dark fw-semibold small text-decoration-none text-truncate d-block" 
                                           title="View / Preview: {{ $file->name }}">
                                            {{ $file->name }}
                                        </a>
                                        <div class="text-muted font-monospace" style="font-size: 0.68rem;">
                                            {{ $file->formatted_size }}
                                            @if($isSharedPublic)
                                                <i class="bi bi-globe2 text-success ms-1" title="Public link enabled"></i>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-0 flex-shrink-0">
                                    <a href="javascript:void(0)" 
                                       onclick="openPreviewModal('{{ addslashes($file->name) }}', '{{ route('files.preview', $file->id) }}', '{{ $file->effective_mime_type }}', '{{ route('files.download', $file->id) }}', {{ (int)$file->size_bytes }}, '{{ $file->formatted_size }}', {{ $file->id }}, {{ auth()->user()->can('share', $file) ? 'true' : 'false' }}, '{{ $shareUrl }}')" 
                                       class="btn btn-sm btn-link text-primary p-1" 
                                       title="View / Preview">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @if($isSharedPublic)
                                    <button type="button"
                                            class="btn btn-sm btn-link text-success p-1"
                                            onclick="copyShareUrl('{{ $shareUrl }}', this)"
                                            title="Copy Public Link">
                                        <i class="bi bi-link-45deg"></i>
                                    </button>
                                    @endif
                                    @can('share', $file)
                                    <button type="button"
                                            class="btn btn-sm btn-link text-success p-1"
                                            onclick="openShareModal('file', {{ $file->id }}, '{{ addslashes($file->name) }}')"
                                            title="Share File">
                                        <i class="bi bi-share"></i>
                                    </button>
                                    @endcan
                                    <a href="{{ route('files.download', $file->id) }}" 
                                       class="btn btn-sm btn-link text-secondary p-1" 
                                       title="Download File">
                                        <i class="bi bi-download"></i>
                                    </a>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        {{-- Inline Expand/Collapse Button --}}
                        <div class="pt-1 text-center border-top mt-1">
                            <button class="btn btn-sm btn-link text-decoration-none text-primary fw-semibold p-0 d-inline-flex align-items-center gap-1" 
                                    type="button" 
                                    data-bs-toggle="collapse" 
                                    data-bs-target="#collapseFolder-{{ $folder->id }}" 
                                    aria-expanded="false" 
                                    onclick="toggleFolderExpand(this, {{ $remainingFiles->count() }})">
                                <i class="bi bi-chevron-down"></i>
                                <span class="expand-label">+{{ $remainingFiles->count() }} more files</span>
                            </button>
                        </div>
                        @endif
                    </div>
                @elseif(($folder->children_count ?? $folder->children()->count()) > 0)
                    @php $subCount = $folder->children_count ?? $folder->children()->count(); @endphp
                    <div class="p-3 text-center text-muted small">
                        <i class="bi bi-folder-symlink text-primary d-block fs-3 mb-1"></i>
                        <span class="fw-semibold text-dark">{{ $subCount }} {{ \Illuminate\Support\Str::plural('subfolder', $subCount) }} inside</span>
                        <div class="text-muted small mt-1">Contains nested folders & files &bull; Click <em>Open Folder &rarr;</em></div>
                    </div>
                @else
                    <div class="p-3 text-center text-muted small">
                        <i class="bi bi-folder2 text-secondary d-block fs-4 mb-1"></i>
                        <span>Empty folder (0 files)</span>
                    </div>
                @endif
            </div>

            <!-- Footer -->
            <div class="card-footer bg-light py-2 px-3 d-flex justify-content-between align-items-center small text-muted" style="font-size: 0.72rem;">
                <span>
                    @if($folder->assignedUser)
                        <i class="bi bi-person-fill me-1 text-primary"></i>{{ $folder->assignedUser->name }}
                        <span class="d-block text-muted" style="font-size: 0.66rem;">{{ $folder->assignedUser->email }}</span>
                    @else
                        <i class="bi bi-building me-1"></i>{{ $folder->department?->code ?? 'Global' }}
                    @endif
                </span>
                <a href="{{ route('drive.index', $folder->uuid) }}" class="text-primary text-decoration-none fw-semibold">
                    Open Folder &rarr;
                </a>
            </div>
        </div>
    </div>
        @endforeach
    </div>

    <!-- Folders List View (Google Drive-style Mobile List + Desktop Table) -->
    <div id="foldersListView" class="card shadow-sm border mb-4">
        <!-- Mobile Google Drive-style Folder List (< 768px) -->
        <div class="gdrive-mobile-list d-md-none">
            @foreach($folders as $folder)
            @php
                $subCount = $folder->children_count ?? $folder->children()->count();
                $fileCount = $folder->files->count();
            @endphp
            <div class="gdrive-mobile-item">
                <a href="{{ route('drive.index', $folder->uuid) }}" class="gdrive-mobile-icon text-decoration-none" style="background: {{ $folder->color }}18;">
                    <i class="bi bi-folder-fill fs-4" style="color: {{ $folder->color }}"></i>
                </a>
                <a href="{{ route('drive.index', $folder->uuid) }}" class="gdrive-mobile-body text-decoration-none">
                    <span class="gdrive-mobile-title">{{ $folder->name }}</span>
                    <div class="gdrive-mobile-meta">
                        <span>
                            @if($subCount > 0)
                                {{ $subCount }} {{ \Illuminate\Support\Str::plural('folder', $subCount) }}@if($fileCount > 0) &bull; @endif
                            @endif
                            @if($fileCount > 0 || $subCount === 0)
                                {{ $fileCount }} {{ \Illuminate\Support\Str::plural('file', $fileCount) }}
                            @endif
                        </span>
                        @if($folder->assignedUser && auth()->user()->isSuperAdmin())
                            <span>&bull; {{ $folder->assignedUser->name }}</span>
                        @endif
                    </div>
                    @if($folder->assignedUser && auth()->user()->isSuperAdmin())
                        <div class="text-muted text-truncate" style="font-size: 0.68rem;">{{ $folder->assignedUser->email }}</div>
                    @endif
                </a>
                <div class="gdrive-mobile-action dropdown">
                    <button class="btn btn-sm btn-light border-0 text-secondary" type="button" data-bs-toggle="dropdown" aria-label="Folder actions">
                        <i class="bi bi-three-dots-vertical"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li>
                            <a class="dropdown-item" href="{{ route('drive.index', $folder->uuid) }}">
                                <i class="bi bi-folder2-open me-2 text-primary"></i>Open Folder
                            </a>
                        </li>
                        @can('update', $folder)
                        <li>
                            <button type="button" class="dropdown-item" onclick="openRenameModal('folder', {{ $folder->id }}, '{{ addslashes($folder->name) }}')">
                                <i class="bi bi-pencil me-2 text-warning"></i>Rename
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item" onclick="openMoveModal('folder', {{ $folder->id }}, '{{ addslashes($folder->name) }}')">
                                <i class="bi bi-folder-symlink me-2 text-info"></i>Move
                            </button>
                        </li>
                        @endcan
                        @can('share', $folder)
                        <li>
                            <button type="button" class="dropdown-item" onclick="openShareModal('folder', {{ $folder->id }}, '{{ addslashes($folder->name) }}')">
                                <i class="bi bi-share me-2 text-success"></i>Share & Permissions
                            </button>
                        </li>
                        @endcan
                        @can('delete', $folder)
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('folders.destroy', $folder->id) }}" method="POST" onsubmit="return confirm('Move folder \'{{ $folder->name }}\' and its contents to Recycle Bin?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="bi bi-trash3 me-2"></i>Delete Folder
                                </button>
                            </form>
                        </li>
                        @endcan
                    </ul>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Desktop Table View (>= 768px) -->
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-uppercase">
                    <tr>
                        <th>Folder Name</th>
                        <th>Contents</th>
                        <th>Assigned User</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($folders as $folder)
                    @php
                        $subCount = $folder->children_count ?? $folder->children()->count();
                        $fileCount = $folder->files->count();
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-folder-fill fs-5 flex-shrink-0" style="color: {{ $folder->color }}"></i>
                                <a href="{{ route('drive.index', $folder->uuid) }}" class="fw-bold text-dark text-decoration-none text-wrap-anywhere">
                                    {{ $folder->name }}
                                </a>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-secondary border small">
                                @if($subCount > 0)
                                    {{ $subCount }} {{ \Illuminate\Support\Str::plural('folder', $subCount) }}@if($fileCount > 0), @endif
                                @endif
                                @if($fileCount > 0 || $subCount === 0)
                                    {{ $fileCount }} {{ \Illuminate\Support\Str::plural('file', $fileCount) }}
                                @endif
                            </span>
                        </td>
                        <td class="small text-muted">
                            @if($folder->assignedUser)
                                <div class="fw-semibold text-dark"><i class="bi bi-person-fill me-1 text-primary"></i>{{ $folder->assignedUser->name }}</div>
                                <div style="font-size: 0.72rem;" class="text-break">{{ $folder->assignedUser->email }}</div>
                            @else
                                <i class="bi bi-building me-1"></i>{{ $folder->department?->code ?? 'Global' }}
                            @endif
                        </td>
                        <td class="text-end">
                            <a href="{{ route('drive.index', $folder->uuid) }}" class="btn btn-sm btn-outline-primary fw-semibold text-nowrap">
                                <i class="bi bi-folder2-open me-1"></i>Open Folder
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

<!-- Files Section -->
<div class="mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="text-uppercase text-muted fw-semibold small mb-0">Files ({{ $files->count() }})</h6>
    </div>

    @if($files->count() > 0)
    <div class="card">
        <!-- Mobile Google Drive-style File List (< 768px) -->
        <div class="gdrive-mobile-list d-md-none">
            @foreach($files as $file)
            @php
                $shareLink = $file->shareLink;
                $isSharedPublic = $file->hasActivePublicShare();
                $isShareExpired = $shareLink && $shareLink->access_type === 'public' && $shareLink->is_enabled && $shareLink->isExpired();
                $shareUrl = $isSharedPublic ? $shareLink->public_url : '';
                $canShareFile = auth()->user()->can('share', $file);
            @endphp
            <div class="gdrive-mobile-item" id="mobile-file-row-{{ $file->id }}">
                <button type="button"
                        class="gdrive-mobile-icon border-0 p-0"
                        onclick="openPreviewModal('{{ addslashes($file->name) }}', '{{ route('files.preview', $file->id) }}', '{{ $file->effective_mime_type }}', '{{ route('files.download', $file->id) }}', {{ (int)$file->size_bytes }}, '{{ $file->formatted_size }}', {{ $file->id }}, {{ $canShareFile ? 'true' : 'false' }}, '{{ $shareUrl }}')"
                        aria-label="Preview {{ $file->name }}">
                    <i class="bi {{ $file->icon_class }} fs-4"></i>
                </button>
                <div class="gdrive-mobile-body">
                    <a href="javascript:void(0)"
                       onclick="openPreviewModal('{{ addslashes($file->name) }}', '{{ route('files.preview', $file->id) }}', '{{ $file->effective_mime_type }}', '{{ route('files.download', $file->id) }}', {{ (int)$file->size_bytes }}, '{{ $file->formatted_size }}', {{ $file->id }}, {{ $canShareFile ? 'true' : 'false' }}, '{{ $shareUrl }}')"
                       class="gdrive-mobile-title"
                       title="{{ $file->name }}">
                        {{ $file->name }}
                    </a>
                    <div class="gdrive-mobile-meta">
                        <span class="fw-medium text-dark">{{ $file->formatted_size }}</span>
                        <span>&bull;</span>
                        <span>{{ $file->created_at->format('M d, Y') }}</span>
                        <span>&bull;</span>
                        <span>{{ $file->uploader?->name ?? 'System' }}</span>
                    </div>
                    <div class="gdrive-mobile-meta mt-1">
                        @if($file->folder && auth()->user()->can('view', $file->folder))
                            <a href="{{ route('drive.index', $file->folder->uuid) }}" class="text-decoration-none text-muted text-truncate" style="max-width: 100%;">
                                <i class="bi bi-folder2 text-primary me-1"></i>{{ $file->folder->name }}
                            </a>
                        @elseif($file->folder)
                            <span class="text-primary"><i class="bi bi-person-check me-1"></i>Shared with you</span>
                        @endif
                        @if($file->extension === 'zip' || str_ends_with(strtolower($file->name), '.zip'))
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.62rem;">ZIP</span>
                        @endif
                        @if($isSharedPublic)
                            <span class="badge bg-success-subtle text-success border border-success-subtle share-status-badge" data-file-id="{{ $file->id }}" style="font-size: 0.62rem;">
                                <i class="bi bi-globe2 me-1"></i>Public
                                @if($shareLink->hasPassword())
                                    <i class="bi bi-lock-fill ms-1"></i>
                                @endif
                            </span>
                        @elseif($isShareExpired)
                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle share-status-badge" data-file-id="{{ $file->id }}" style="font-size: 0.62rem;">
                                <i class="bi bi-clock-history me-1"></i>Expired
                            </span>
                        @else
                            <span class="badge bg-success-subtle text-success border border-success-subtle share-status-badge d-none" data-file-id="{{ $file->id }}" style="font-size: 0.62rem;"></span>
                        @endif
                    </div>
                </div>
                <div class="gdrive-mobile-action dropdown">
                    <button class="btn btn-sm btn-light border-0 text-secondary" type="button" data-bs-toggle="dropdown" aria-label="Actions for {{ $file->name }}">
                        <i class="bi bi-three-dots-vertical"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li>
                            <button type="button" class="dropdown-item" onclick="openPreviewModal('{{ addslashes($file->name) }}', '{{ route('files.preview', $file->id) }}', '{{ $file->effective_mime_type }}', '{{ route('files.download', $file->id) }}', {{ (int)$file->size_bytes }}, '{{ $file->formatted_size }}', {{ $file->id }}, {{ $canShareFile ? 'true' : 'false' }}, '{{ $shareUrl }}')">
                                <i class="bi bi-eye me-2 text-primary"></i>Preview
                            </button>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('files.download', $file->id) }}">
                                <i class="bi bi-download me-2 text-secondary"></i>Download
                            </a>
                        </li>
                        @if($canShareFile)
                        <li>
                            <button type="button" class="dropdown-item" onclick="openShareModal('file', {{ $file->id }}, '{{ addslashes($file->name) }}')">
                                <i class="bi bi-share me-2 text-success"></i>Share File
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item copy-link-btn" data-file-id="{{ $file->id }}" data-share-url="{{ $shareUrl }}" onclick="handleCopyLinkClick(this, {{ $file->id }}, '{{ addslashes($file->name) }}')">
                                <i class="bi bi-link-45deg me-2 text-success"></i>Copy Link
                            </button>
                        </li>
                        @endif
                        @if($file->extension === 'zip' || str_ends_with(strtolower($file->name), '.zip'))
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('files.extract', $file->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-primary fw-semibold">
                                    <i class="bi bi-file-earmark-zip me-2 text-primary"></i>Extract Archive...
                                </button>
                            </form>
                        </li>
                        @endif
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <button type="button" class="dropdown-item" onclick="openVersionModal({{ $file->id }}, '{{ addslashes($file->name) }}')">
                                <i class="bi bi-clock-history me-2 text-info"></i>Version History
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item" onclick="openRenameModal('file', {{ $file->id }}, '{{ addslashes($file->name) }}')">
                                <i class="bi bi-pencil me-2 text-warning"></i>Rename
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item" onclick="openMoveModal('file', {{ $file->id }}, '{{ addslashes($file->name) }}')">
                                <i class="bi bi-folder-symlink me-2 text-primary"></i>Move
                            </button>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item" onclick="openShareModal('file', {{ $file->id }}, '{{ addslashes($file->name) }}')">
                                <i class="bi bi-shield-check me-2 text-success"></i>Manage Permissions
                            </button>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('files.destroy', $file->id) }}" method="POST" onsubmit="return confirm('Move \'{{ $file->name }}\' to Recycle Bin?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="bi bi-trash3 me-2"></i>Delete File
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Desktop Table View (>= 768px) -->
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small text-muted">
                    <tr>
                        <th style="width: 40px;"></th>
                        <th>Name</th>
                        <th>Size</th>
                        <th class="d-none d-lg-table-cell">Uploaded By</th>
                        <th class="d-none d-lg-table-cell">Date</th>
                        <th class="d-none d-xl-table-cell">Checksum (SHA-256)</th>
                        <th class="text-end" style="width: 120px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($files as $file)
                    @php
                        $shareLink = $file->shareLink;
                        $isSharedPublic = $file->hasActivePublicShare();
                        $isShareExpired = $shareLink && $shareLink->access_type === 'public' && $shareLink->is_enabled && $shareLink->isExpired();
                        $shareUrl = $isSharedPublic ? $shareLink->public_url : '';
                        $canShareFile = auth()->user()->can('share', $file);
                    @endphp
                    <tr id="file-row-{{ $file->id }}">
                        <td class="text-center">
                            <i class="bi {{ $file->icon_class }} fs-4"></i>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div>
                                    <div class="fw-semibold text-dark text-wrap-anywhere" style="max-width: 300px;" title="{{ $file->name }}">
                                        <a href="javascript:void(0)" onclick="openPreviewModal('{{ addslashes($file->name) }}', '{{ route('files.preview', $file->id) }}', '{{ $file->effective_mime_type }}', '{{ route('files.download', $file->id) }}', {{ (int)$file->size_bytes }}, '{{ $file->formatted_size }}', {{ $file->id }}, {{ $canShareFile ? 'true' : 'false' }}, '{{ $shareUrl }}')" class="text-decoration-none text-dark" title="Click to View: {{ $file->name }}">
                                            {{ $file->name }}
                                        </a>
                                        @if($file->extension === 'zip' || str_ends_with(strtolower($file->name), '.zip'))
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1" style="font-size: 0.65rem;">ZIP Archive</span>
                                        @endif
                                        @if($isSharedPublic)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle ms-1 share-status-badge" data-file-id="{{ $file->id }}" style="font-size: 0.65rem;" title="Anyone with the link can preview">
                                                <i class="bi bi-globe2 me-1"></i>Public
                                                @if($shareLink->hasPassword())
                                                    <i class="bi bi-lock-fill ms-1" title="Password protected"></i>
                                                @endif
                                            </span>
                                        @elseif($isShareExpired)
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle ms-1 share-status-badge" data-file-id="{{ $file->id }}" style="font-size: 0.65rem;" title="Public link has expired">
                                                <i class="bi bi-clock-history me-1"></i>Link Expired
                                            </span>
                                        @else
                                            <span class="badge bg-success-subtle text-success border border-success-subtle ms-1 share-status-badge d-none" data-file-id="{{ $file->id }}" style="font-size: 0.65rem;"></span>
                                        @endif
                                    </div>
                                    <div class="d-flex align-items-center gap-2 text-muted" style="font-size: 0.72rem;">
                                        <span>{{ $file->mime_type }}</span>
                                        @if($file->folder && auth()->user()->can('view', $file->folder))
                                        <span>•</span>
                                        <a href="{{ route('drive.index', $file->folder->uuid) }}" class="text-decoration-none text-muted" title="Located in folder: {{ $file->folder->name }}">
                                            <i class="bi bi-folder2 text-primary me-1"></i>{{ $file->folder->name }}
                                        </a>
                                        @elseif($file->folder)
                                        <span>•</span>
                                        <span class="text-primary"><i class="bi bi-person-check me-1"></i>Shared with you</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="small fw-semibold text-dark text-nowrap">{{ $file->formatted_size }}</td>
                        <td class="small text-muted d-none d-lg-table-cell">{{ $file->uploader?->name ?? 'System' }}</td>
                        <td class="small text-muted d-none d-lg-table-cell text-nowrap">{{ $file->created_at->format('M d, Y H:i') }}</td>
                        <td class="small text-muted font-monospace d-none d-xl-table-cell" style="font-size: 0.7rem;" title="{{ $file->checksum_sha256 }}">
                            {{ substr($file->checksum_sha256, 0, 12) }}...{{ substr($file->checksum_sha256, -6) }}
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-light border text-primary" onclick="openPreviewModal('{{ addslashes($file->name) }}', '{{ route('files.preview', $file->id) }}', '{{ $file->effective_mime_type }}', '{{ route('files.download', $file->id) }}', {{ (int)$file->size_bytes }}, '{{ $file->formatted_size }}', {{ $file->id }}, {{ $canShareFile ? 'true' : 'false' }}, '{{ $shareUrl }}')" title="View / Preview File">
                                    <i class="bi bi-eye"></i>
                                </button>
                                @if($canShareFile)
                                <button type="button" class="btn btn-light border text-success" onclick="openShareModal('file', {{ $file->id }}, '{{ addslashes($file->name) }}')" title="Share File">
                                    <i class="bi bi-share"></i>
                                </button>
                                <button type="button"
                                        class="btn btn-light border {{ $isSharedPublic ? 'text-success' : 'text-secondary' }} copy-link-btn"
                                        data-file-id="{{ $file->id }}"
                                        data-share-url="{{ $shareUrl }}"
                                        onclick="handleCopyLinkClick(this, {{ $file->id }}, '{{ addslashes($file->name) }}')"
                                        title="{{ $isSharedPublic ? 'Copy Public Link' : 'Copy Link (Enable sharing first)' }}">
                                    <i class="bi bi-link-45deg"></i>
                                </button>
                                @endif
                                <a href="{{ route('files.download', $file->id) }}" class="btn btn-light border" title="Download File">
                                    <i class="bi bi-download"></i>
                                </a>
                                @if($file->extension === 'zip' || str_ends_with(strtolower($file->name), '.zip'))
                                <form action="{{ route('files.extract', $file->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-primary" title="Extract ZIP Archive into Drive">
                                        <i class="bi bi-file-earmark-zip"></i>
                                    </button>
                                </form>
                                @endif
                                <button type="button" class="btn btn-light border dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown"></button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('files.preview', $file->id) }}" target="_blank">
                                            <i class="bi bi-box-arrow-up-right me-2 text-primary"></i>View in New Tab
                                        </a>
                                    </li>
                                    @if($canShareFile)
                                    <li>
                                        <button type="button" class="dropdown-item" onclick="openShareModal('file', {{ $file->id }}, '{{ addslashes($file->name) }}')">
                                            <i class="bi bi-share me-2 text-success"></i>Share File
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item" onclick="handleCopyLinkClick(document.querySelector('.copy-link-btn[data-file-id=\'{{ $file->id }}\']'), {{ $file->id }}, '{{ addslashes($file->name) }}')">
                                            <i class="bi bi-link-45deg me-2 text-success"></i>Copy Link
                                        </button>
                                    </li>
                                    @endif
                                    <li><hr class="dropdown-divider"></li>
                                    @if($file->extension === 'zip' || str_ends_with(strtolower($file->name), '.zip'))
                                    <li>
                                        <form action="{{ route('files.extract', $file->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="dropdown-item text-primary fw-semibold">
                                                <i class="bi bi-file-earmark-zip me-2 text-primary"></i>Extract Archive...
                                            </button>
                                        </form>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    @endif
                                    <li>
                                        <button class="dropdown-item" onclick="openVersionModal({{ $file->id }}, '{{ addslashes($file->name) }}')">
                                            <i class="bi bi-clock-history me-2 text-info"></i>Version History
                                        </button>
                                    </li>
                                    <li>
                                        <button class="dropdown-item" onclick="openRenameModal('file', {{ $file->id }}, '{{ addslashes($file->name) }}')">
                                            <i class="bi bi-pencil me-2 text-warning"></i>Rename
                                        </button>
                                    </li>
                                    <li>
                                        <button class="dropdown-item" onclick="openMoveModal('file', {{ $file->id }}, '{{ addslashes($file->name) }}')">
                                            <i class="bi bi-folder-symlink me-2 text-primary"></i>Move
                                        </button>
                                    </li>
                                    <li>
                                        <button class="dropdown-item" onclick="openShareModal('file', {{ $file->id }}, '{{ addslashes($file->name) }}')">
                                            <i class="bi bi-shield-check me-2 text-success"></i>Manage Permissions
                                        </button>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="{{ route('files.destroy', $file->id) }}" method="POST" onsubmit="return confirm('Move \'{{ $file->name }}\' to Recycle Bin?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger">
                                                <i class="bi bi-trash3 me-2"></i>Delete File
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @else
        @if($folders->count() === 0)
        <div class="card p-5 text-center text-muted">
            <i class="bi bi-folder2-open display-4 text-secondary mb-3"></i>
            <h5 class="fw-bold text-dark">This folder is empty</h5>
            <p class="small mb-3">Upload documents or create a new subfolder to organize your company files.</p>
            <div class="d-flex justify-content-center gap-2">
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadFileModal">
                    <i class="bi bi-cloud-arrow-up me-1"></i> Upload Files
                </button>
                <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#newFolderModal">
                    <i class="bi bi-folder-plus me-1"></i> New Folder
                </button>
            </div>
        </div>
        @endif
    @endif
</div>

<!-- ==================== MODALS ==================== -->

<!-- 1. New Folder Modal -->
<div class="modal fade" id="newFolderModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('folders.store') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="parent_id" value="{{ $currentFolder?->id }}">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-folder-plus text-primary me-2"></i>Create New Folder</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Folder Name</label>
                    <input type="text" name="name" class="form-control" required placeholder="e.g. Q4 Financials">
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold">Department (Optional)</label>
                        <select name="department_id" class="form-select">
                            <option value="">Company-Wide / Shared</option>
                            @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ $currentFolder?->department_id == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold">Folder Color</label>
                        <select name="color" class="form-select">
                            <option value="#4f46e5">Indigo</option>
                            <option value="#2563eb">Blue</option>
                            <option value="#059669">Green</option>
                            <option value="#ea580c">Orange</option>
                            <option value="#dc2626">Red</option>
                            <option value="#7c3aed">Purple</option>
                        </select>
                    </div>
                </div>
                @if(!$currentFolder && auth()->user()->isSuperAdmin())
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Assign to User</label>
                    <select name="assigned_user_id" class="form-select">
                        <option value="">None (Super Admin Only)</option>
                        @foreach($allUsers as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                        @endforeach
                    </select>
                    <div class="form-text small">Assigned user will receive dedicated access to this folder and its subcontents.</div>
                </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Folder</button>
            </div>
        </form>
    </div>
</div>

<!-- 2. Upload File(s) Modal -->
<div class="modal fade" id="uploadFileModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form id="uploadForm" action="{{ route('files.upload') }}" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            <input type="hidden" name="folder_id" value="{{ $currentFolder?->id }}">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-cloud-arrow-up text-primary me-2"></i>Upload File(s)</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Detected Google Takeout / Drive ZIP Notice -->
                <div id="takeoutZipDetectedAlert" class="alert alert-info d-none p-3 mb-3 border border-info-subtle">
                    <div class="d-flex align-items-start gap-2">
                        <i class="bi bi-box-arrow-in-down fs-4 text-primary mt-1"></i>
                        <div>
                            <div class="fw-bold">Google Takeout / Drive Archive Detected</div>
                            <div class="small text-muted mb-2">
                                You selected a ZIP backup archive: <span id="detectedZipName" class="font-monospace fw-semibold text-dark"></span>.
                                <br>To automatically inspect, verify integrity, and <strong>extract all nested folders & files</strong> into Company Drive, please use the <strong>Google Takeout Import Center</strong>!
                            </div>
                            <a href="{{ route('imports.index') }}" class="btn btn-sm btn-primary">
                                <i class="bi bi-box-arrow-in-down me-1"></i> Go to Google Takeout Import Center &rarr;
                            </a>
                        </div>
                    </div>
                </div>

                <div class="border border-2 border-dashed rounded p-4 text-center mb-3 bg-light" id="dropZone">
                    <i class="bi bi-cloud-arrow-up display-4 text-primary d-block mb-2"></i>
                    <h6 class="fw-bold">Drag and drop files here</h6>
                    <p class="text-muted small mb-3">Supports any file size (multi-GB files uploaded in safe chunks)</p>
                    <input type="file" name="files[]" id="fileInput" class="form-control w-100 mx-auto" style="max-width: 360px;" multiple required>
                    <div class="small text-muted mt-2">All files stored privately with SHA-256 integrity verification.</div>
                </div>

                <div class="progress mb-2 d-none" id="uploadProgressContainer" style="height: 12px;">
                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="uploadProgressBar" role="progressbar" style="width: 0%"></div>
                </div>
                <div id="uploadStatusText" class="small text-muted text-center d-none">Uploading...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" id="startUploadBtn" class="btn btn-primary">Upload Now</button>
            </div>
        </form>
    </div>
</div>

<!-- 3. Rename Modal -->
<div class="modal fade" id="renameModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="renameForm" method="POST" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-pencil text-warning me-2"></i>Rename Item</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">New Name</label>
                    <input type="text" id="renameInput" name="name" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Name</button>
            </div>
        </form>
    </div>
</div>

<!-- 4. Move Modal -->
<div class="modal fade" id="moveModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="moveForm" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-folder-symlink text-primary me-2"></i>Move Item</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Destination Folder</label>
                    <select name="target_folder_id" class="form-select">
                        <option value="">Root Storage (Top Level)</option>
                        @foreach($allSystemFolders as $sysFolder)
                        <option value="{{ $sysFolder->id }}">{{ $sysFolder->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Move Here</button>
            </div>
        </form>
    </div>
</div>

<!-- 5. Share & Permissions Modal -->
<div class="modal fade" id="shareModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-shield-check text-success me-2"></i>Manage Permissions: <span id="shareItemName"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Public Link Sharing Section (Files Only) -->
                <div id="publicShareSection" class="card border mb-3 d-none">
                    <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                        <span class="fw-semibold small"><i class="bi bi-link-45deg text-primary me-1 fs-6"></i>Public Link Sharing</span>
                        <span id="publicShareStatusBadge" class="badge bg-secondary-subtle text-secondary border small">Restricted</span>
                    </div>
                    <div class="card-body p-3">
                        <div id="publicShareAlert" class="alert py-2 px-3 small d-none mb-3"></div>

                        <!-- Access Level Options -->
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="d-flex align-items-start gap-2 p-2 border rounded cursor-pointer h-100" id="accessRestrictedCard" style="cursor: pointer;">
                                    <input class="form-check-input mt-1 flex-shrink-0" type="radio" name="shareAccessType" id="accessRestricted" value="restricted" checked onchange="onShareAccessTypeChange()">
                                    <span>
                                        <span class="d-block fw-semibold small"><i class="bi bi-lock-fill text-secondary me-1"></i>Restricted</span>
                                        <span class="d-block text-muted" style="font-size: 0.72rem;">Only authorized users can access this file.</span>
                                    </span>
                                </label>
                            </div>
                            <div class="col-md-6">
                                <label class="d-flex align-items-start gap-2 p-2 border rounded cursor-pointer h-100" id="accessPublicCard" style="cursor: pointer;">
                                    <input class="form-check-input mt-1 flex-shrink-0" type="radio" name="shareAccessType" id="accessPublic" value="public" onchange="onShareAccessTypeChange()">
                                    <span>
                                        <span class="d-block fw-semibold small"><i class="bi bi-globe2 text-success me-1"></i>Anyone with the link</span>
                                        <span class="d-block text-muted" style="font-size: 0.72rem;">Anyone can preview without logging in.</span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <!-- Public Link URL & Copy Row -->
                        <div id="publicShareLinkBox" class="d-none">
                            <label class="form-label small fw-semibold mb-1">Shareable Link</label>
                            <div class="input-group input-group-sm mb-3">
                                <input type="text" id="publicShareUrlInput" class="form-control font-monospace bg-light" readonly placeholder="Click Save Settings to generate link">
                                <button type="button" class="btn btn-primary" id="modalCopyLinkBtn" onclick="copyShareUrl(document.getElementById('publicShareUrlInput').value, this)">
                                    <i class="bi bi-clipboard me-1"></i>Copy Link
                                </button>
                                <a href="#" id="modalOpenPublicBtn" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary d-none" title="Open Public Preview">
                                    <i class="bi bi-box-arrow-up-right"></i>
                                </a>
                            </div>

                            <!-- Download Permission, Expiry, Password -->
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1"><i class="bi bi-clock me-1 text-warning"></i>Link Expiry (Optional)</label>
                                    <input type="datetime-local" id="shareExpiresAt" class="form-control form-control-sm">
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        <button type="button" class="btn btn-outline-secondary py-0 px-1" style="font-size: 0.68rem;" onclick="setExpiryPreset(1)">+1h</button>
                                        <button type="button" class="btn btn-outline-secondary py-0 px-1" style="font-size: 0.68rem;" onclick="setExpiryPreset(24)">+1d</button>
                                        <button type="button" class="btn btn-outline-secondary py-0 px-1" style="font-size: 0.68rem;" onclick="setExpiryPreset(168)">+7d</button>
                                        <button type="button" class="btn btn-outline-secondary py-0 px-1" style="font-size: 0.68rem;" onclick="setExpiryPreset(720)">+30d</button>
                                        <button type="button" class="btn btn-outline-danger py-0 px-1" style="font-size: 0.68rem;" onclick="clearExpiryPreset()">Clear</button>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">
                                        <i class="bi bi-shield-lock me-1 text-info"></i>Password Protection (Optional)
                                        <span id="sharePasswordSetBadge" class="badge bg-info-subtle text-info border ms-1 d-none" style="font-size: 0.65rem;">Set</span>
                                    </label>
                                    <input type="password" id="sharePasswordInput" class="form-control form-control-sm" placeholder="Min 4 chars (leave blank to keep)" autocomplete="new-password">
                                    <div class="form-check mt-1 d-none" id="removePasswordWrap">
                                        <input class="form-check-input" type="checkbox" id="shareRemovePassword">
                                        <label class="form-check-label small text-danger" for="shareRemovePassword">Remove existing password</label>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 p-2 rounded bg-light border">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" id="shareAllowDownload" checked>
                                    <label class="form-check-label small fw-semibold" for="shareAllowDownload">Allow viewers to download this file</label>
                                </div>
                                <span id="shareStatsText" class="text-muted small d-none"></span>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-sm btn-success" id="saveShareSettingsBtn" onclick="savePublicShareSettings()">
                                    <i class="bi bi-check2-circle me-1"></i>Save Sharing Settings
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="regenerateShareBtn" onclick="regeneratePublicShareLink()">
                                    <i class="bi bi-arrow-repeat me-1"></i>Regenerate Link
                                </button>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-danger d-none" id="disableShareBtn" onclick="disablePublicShareLink()">
                                <i class="bi bi-slash-circle me-1"></i>Disable Public Sharing
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Add User Permission Form -->
                <div class="card p-3 bg-light mb-3">
                    <h6 class="fw-semibold small mb-2">Grant User Permission</h6>
                    <div class="row g-2 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label small text-muted">User</label>
                            <select id="shareUserSelect" class="form-select form-select-sm">
                                <option value="">Select an active user...</option>
                                @foreach($allUsers as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small text-muted d-block">Allowed Actions</label>
                            <div class="d-flex flex-wrap gap-2">
                                <div class="form-check form-check-inline small">
                                    <input class="form-check-input" type="checkbox" id="permView" checked disabled>
                                    <label class="form-check-label" for="permView">View</label>
                                </div>
                                <div class="form-check form-check-inline small">
                                    <input class="form-check-input" type="checkbox" id="permDownload" checked>
                                    <label class="form-check-label" for="permDownload">Download</label>
                                </div>
                                <div class="form-check form-check-inline small">
                                    <input class="form-check-input" type="checkbox" id="permUpload">
                                    <label class="form-check-label" for="permUpload">Upload</label>
                                </div>
                                <div class="form-check form-check-inline small">
                                    <input class="form-check-input" type="checkbox" id="permEdit">
                                    <label class="form-check-label" for="permEdit">Edit</label>
                                </div>
                                <div class="form-check form-check-inline small">
                                    <input class="form-check-input" type="checkbox" id="permDelete">
                                    <label class="form-check-label" for="permDelete">Delete</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="text-end mt-2">
                        <button type="button" class="btn btn-sm btn-primary" onclick="submitSharePermission()">
                            <i class="bi bi-plus-circle me-1"></i> Grant Permission
                        </button>
                    </div>
                </div>

                <!-- Existing Permissions Table -->
                <h6 class="fw-semibold small text-muted mb-2">Explicit Item Permissions</h6>
                <div class="table-responsive table-stack-mobile-wrap">
                    <table class="table table-sm table-bordered align-middle small mb-0 table-stack-mobile">
                        <thead class="table-light">
                            <tr>
                                <th>User</th>
                                <th>View</th>
                                <th>Download</th>
                                <th>Upload</th>
                                <th>Edit</th>
                                <th>Delete</th>
                                <th class="text-end">Revoke</th>
                            </tr>
                        </thead>
                        <tbody id="sharePermissionsList">
                            <tr>
                                <td colspan="7" class="text-center py-3 text-muted mobile-cell-empty">Loading permissions...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- 6. Preview Modal (Fully Responsive with Inline PDF.js) -->
<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-fullscreen-sm-down modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content shadow-lg border-0">
            <div class="preview-modal-header">
                <div class="preview-header-top">
                    <div class="preview-header-title-wrap">
                        <i class="bi bi-file-earmark-text text-primary fs-5 flex-shrink-0"></i>
                        <h6 class="modal-title fw-bold text-truncate mb-0" id="previewModalTitle">Document Preview</h6>
                    </div>
                    <button type="button" class="btn-close flex-shrink-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="preview-toolbar">
                    <button type="button" id="previewModalCopyLink" class="btn btn-sm btn-outline-success d-none" title="Copy public share link">
                        <i class="bi bi-link-45deg"></i><span>Copy Link</span>
                    </button>
                    <button type="button" id="previewModalShare" class="btn btn-sm btn-success d-none" title="Share file">
                        <i class="bi bi-share"></i><span>Share</span>
                    </button>
                    <a id="previewModalNewTab" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary" title="Open in new window / full tab">
                        <i class="bi bi-box-arrow-up-right"></i><span>Full View</span>
                    </a>
                    <a id="previewModalDownload" href="#" class="btn btn-sm btn-outline-secondary" download title="Download file">
                        <i class="bi bi-download"></i><span>Download</span>
                    </a>
                </div>
            </div>
            <div class="modal-body p-0 text-center bg-dark" style="min-height: 60vh;" id="previewModalBody">
                <!-- Content injected dynamically -->
            </div>
        </div>
    </div>
</div>

<!-- 7. Version History Modal -->
<div class="modal fade" id="versionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-clock-history text-info me-2"></i>Version History: <span id="versionFileName"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Upload New Version Form -->
                <form id="uploadVersionForm" method="POST" enctype="multipart/form-data" class="card p-3 bg-light mb-3">
                    @csrf
                    <h6 class="fw-semibold small mb-2">Upload New Version</h6>
                    <div class="row g-2 align-items-center">
                        <div class="col-12 col-md-6">
                            <input type="file" name="version_file" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <input type="text" name="change_summary" class="form-control form-control-sm" placeholder="Summary of changes...">
                        </div>
                        <div class="col-12 col-md-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100">Upload</button>
                        </div>
                    </div>
                </form>

                <p class="small text-muted">All previous versions are preserved privately with full SHA-256 integrity checksums.</p>
            </div>
        </div>
    </div>
</div>
<!-- Toast Notification for Copy Link -->
<div class="drive-toast-container">
    <div id="shareToast" class="toast align-items-center text-bg-dark border-0 shadow" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill text-success"></i>
                <span id="shareToastText">Link copied to clipboard!</span>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let currentShareType = null;
    let currentShareId = null;

    // Open Rename Modal
    function openRenameModal(type, id, currentName) {
        const form = document.getElementById('renameForm');
        form.action = type === 'folder' ? appUrl('/folders/' + id) : appUrl('/files/' + id);
        document.getElementById('renameInput').value = currentName;
        new bootstrap.Modal(document.getElementById('renameModal')).show();
    }

    // Open Move Modal
    function openMoveModal(type, id, name) {
        const form = document.getElementById('moveForm');
        form.action = type === 'folder' ? appUrl('/folders/' + id + '/move') : appUrl('/files/' + id + '/move');
        new bootstrap.Modal(document.getElementById('moveModal')).show();
    }

    // Open Share Modal
    function openShareModal(type, id, name) {
        currentShareType = type;
        currentShareId = id;
        document.getElementById('shareItemName').innerText = name;
        const publicSection = document.getElementById('publicShareSection');
        if (type === 'file') {
            publicSection.classList.remove('d-none');
            loadPublicShareLink();
        } else {
            publicSection.classList.add('d-none');
        }
        loadPermissions();
        new bootstrap.Modal(document.getElementById('shareModal')).show();
    }

    function showShareToast(message) {
        const toastEl = document.getElementById('shareToast');
        const toastText = document.getElementById('shareToastText');
        if (!toastEl || !toastText) return;
        toastText.innerText = message;
        bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 2800 }).show();
    }

    function copyShareUrl(url, btn = null) {
        if (!url) {
            showShareToast('Enable "Anyone with the link" first to generate a shareable link.');
            return;
        }
        const onSuccess = () => {
            showShareToast('Share link copied to clipboard!');
            if (btn) {
                const origHtml = btn.innerHTML;
                btn.innerHTML = btn.tagName === 'BUTTON' && btn.innerText.trim() !== ''
                    ? '<i class="bi bi-check2 me-1"></i>Copied!'
                    : '<i class="bi bi-check2 text-success"></i>';
                setTimeout(() => { btn.innerHTML = origHtml; }, 1600);
            }
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(url).then(onSuccess).catch(() => fallbackCopyText(url, onSuccess));
        } else {
            fallbackCopyText(url, onSuccess);
        }
    }

    function fallbackCopyText(text, onSuccess) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        try {
            document.execCommand('copy');
            onSuccess();
        } catch (err) {
            prompt('Copy this share link:', text);
        }
        document.body.removeChild(ta);
    }

    function handleCopyLinkClick(btn, fileId, fileName) {
        const shareUrl = btn ? btn.getAttribute('data-share-url') : '';
        if (shareUrl) {
            copyShareUrl(shareUrl, btn);
        } else {
            openShareModal('file', fileId, fileName);
            setShareAlert('info', 'This file is currently Restricted. Switch to "Anyone with the link" and click Save to create a public link.');
        }
    }

    function setShareAlert(type, message) {
        const alertEl = document.getElementById('publicShareAlert');
        if (!alertEl) return;
        if (!message) {
            alertEl.className = 'alert py-2 px-3 small d-none mb-3';
            alertEl.innerText = '';
            return;
        }
        alertEl.className = `alert alert-${type} py-2 px-3 small mb-3`;
        alertEl.innerText = message;
    }

    function onShareAccessTypeChange() {
        const isPublic = document.getElementById('accessPublic').checked;
        const linkBox = document.getElementById('publicShareLinkBox');
        const restrictedCard = document.getElementById('accessRestrictedCard');
        const publicCard = document.getElementById('accessPublicCard');

        if (isPublic) {
            linkBox.classList.remove('d-none');
            publicCard.classList.add('border-success', 'bg-success-subtle');
            restrictedCard.classList.remove('border-secondary', 'bg-light');
        } else {
            linkBox.classList.add('d-none');
            restrictedCard.classList.add('border-secondary', 'bg-light');
            publicCard.classList.remove('border-success', 'bg-success-subtle');
        }
    }

    function renderPublicShareState(link) {
        const isPublic = link.access_type === 'public' && link.is_enabled;
        document.getElementById('accessPublic').checked = isPublic;
        document.getElementById('accessRestricted').checked = !isPublic;
        onShareAccessTypeChange();

        const statusBadge = document.getElementById('publicShareStatusBadge');
        if (link.is_publicly_active) {
            statusBadge.className = 'badge bg-success-subtle text-success border border-success-subtle small';
            statusBadge.innerHTML = '<i class="bi bi-globe2 me-1"></i>Anyone with the link' + (link.has_password ? ' &bull; <i class="bi bi-lock-fill"></i>' : '');
        } else if (isPublic && link.is_expired) {
            statusBadge.className = 'badge bg-warning-subtle text-warning border border-warning-subtle small';
            statusBadge.innerHTML = '<i class="bi bi-clock-history me-1"></i>Link Expired';
        } else {
            statusBadge.className = 'badge bg-secondary-subtle text-secondary border small';
            statusBadge.innerHTML = '<i class="bi bi-lock-fill me-1"></i>Restricted';
        }

        const urlInput = document.getElementById('publicShareUrlInput');
        const openBtn = document.getElementById('modalOpenPublicBtn');
        const copyBtn = document.getElementById('modalCopyLinkBtn');
        urlInput.value = link.public_url || '';
        copyBtn.disabled = !link.public_url;
        if (link.is_publicly_active && link.public_url) {
            openBtn.href = link.public_url;
            openBtn.classList.remove('d-none');
        } else {
            openBtn.classList.add('d-none');
        }

        document.getElementById('shareAllowDownload').checked = link.allow_download !== false;
        document.getElementById('shareExpiresAt').value = link.expires_at_input || '';
        document.getElementById('sharePasswordInput').value = '';
        document.getElementById('shareRemovePassword').checked = false;

        const pwBadge = document.getElementById('sharePasswordSetBadge');
        const removePwWrap = document.getElementById('removePasswordWrap');
        if (link.has_password) {
            pwBadge.classList.remove('d-none');
            removePwWrap.classList.remove('d-none');
        } else {
            pwBadge.classList.add('d-none');
            removePwWrap.classList.add('d-none');
        }

        const regenBtn = document.getElementById('regenerateShareBtn');
        const disableBtn = document.getElementById('disableShareBtn');
        if (link.token) {
            regenBtn.classList.remove('d-none');
        } else {
            regenBtn.classList.add('d-none');
        }
        if (isPublic) {
            disableBtn.classList.remove('d-none');
        } else {
            disableBtn.classList.add('d-none');
        }

        const statsEl = document.getElementById('shareStatsText');
        if (link.token && (link.view_count > 0 || link.download_count > 0)) {
            statsEl.classList.remove('d-none');
            statsEl.innerText = `${link.view_count} view${link.view_count === 1 ? '' : 's'} • ${link.download_count} download${link.download_count === 1 ? '' : 's'}`;
        } else {
            statsEl.classList.add('d-none');
        }

        // Sync table row badge & copy-link button dynamically
        syncFileRowShareUi(currentShareId, link);
    }

    function syncFileRowShareUi(fileId, link) {
        const badge = document.querySelector(`.share-status-badge[data-file-id="${fileId}"]`);
        const copyBtn = document.querySelector(`.copy-link-btn[data-file-id="${fileId}"]`);
        if (badge) {
            if (link.is_publicly_active) {
                badge.className = 'badge bg-success-subtle text-success border border-success-subtle ms-1 share-status-badge';
                badge.innerHTML = '<i class="bi bi-globe2 me-1"></i>Public' + (link.has_password ? ' <i class="bi bi-lock-fill ms-1" title="Password protected"></i>' : '');
            } else if (link.access_type === 'public' && link.is_enabled && link.is_expired) {
                badge.className = 'badge bg-warning-subtle text-warning border border-warning-subtle ms-1 share-status-badge';
                badge.innerHTML = '<i class="bi bi-clock-history me-1"></i>Link Expired';
            } else {
                badge.className = 'badge bg-success-subtle text-success border border-success-subtle ms-1 share-status-badge d-none';
                badge.innerHTML = '';
            }
        }
        if (copyBtn) {
            const activeUrl = link.is_publicly_active ? (link.public_url || '') : '';
            copyBtn.setAttribute('data-share-url', activeUrl);
            if (activeUrl) {
                copyBtn.classList.remove('text-secondary');
                copyBtn.classList.add('text-success');
                copyBtn.title = 'Copy Public Link';
            } else {
                copyBtn.classList.remove('text-success');
                copyBtn.classList.add('text-secondary');
                copyBtn.title = 'Copy Link (Enable sharing first)';
            }
        }
    }

    function loadPublicShareLink() {
        setShareAlert(null, '');
        fetch(appUrl('/files/' + currentShareId + '/share-link'), {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.success && data.share_link) {
                renderPublicShareState(data.share_link);
            }
        })
        .catch(() => setShareAlert('danger', 'Failed to load sharing settings.'));
    }

    function savePublicShareSettings() {
        const btn = document.getElementById('saveShareSettingsBtn');
        const accessType = document.getElementById('accessPublic').checked ? 'public' : 'restricted';
        const payload = {
            access_type: accessType,
            allow_download: document.getElementById('shareAllowDownload').checked,
            expires_at: document.getElementById('shareExpiresAt').value || null,
            password: document.getElementById('sharePasswordInput').value || null,
            remove_password: document.getElementById('shareRemovePassword').checked
        };

        btn.disabled = true;
        setShareAlert(null, '');

        fetch(appUrl('/files/' + currentShareId + '/share-link'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(payload)
        })
        .then(async res => ({ status: res.status, data: await res.json() }))
        .then(({ status, data }) => {
            btn.disabled = false;
            if (status >= 200 && status < 300 && data.success) {
                renderPublicShareState(data.share_link);
                setShareAlert('success', data.message);
                showShareToast(accessType === 'public' ? 'Public link enabled!' : 'File set to Restricted.');
            } else {
                const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                setShareAlert('danger', firstErr || data.message || 'Could not update sharing settings.');
            }
        })
        .catch(() => {
            btn.disabled = false;
            setShareAlert('danger', 'Network error while saving sharing settings.');
        });
    }

    function regeneratePublicShareLink() {
        if (!confirm('Generate a new public link? The old link will stop working immediately.')) return;

        fetch(appUrl('/files/' + currentShareId + '/share-link/regenerate'), {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                renderPublicShareState(data.share_link);
                setShareAlert('success', data.message);
                showShareToast('New link generated!');
            } else {
                setShareAlert('danger', data.message || 'Could not regenerate link.');
            }
        });
    }

    function disablePublicShareLink() {
        if (!confirm('Disable public sharing? Anyone using the existing link will immediately lose access.')) return;

        fetch(appUrl('/files/' + currentShareId + '/share-link/disable'), {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                renderPublicShareState(data.share_link);
                setShareAlert('warning', data.message);
                showShareToast('Public sharing disabled.');
            } else {
                setShareAlert('danger', data.message || 'Could not disable public sharing.');
            }
        });
    }

    function setExpiryPreset(hours) {
        const dt = new Date(Date.now() + hours * 3600 * 1000);
        const pad = n => String(n).padStart(2, '0');
        document.getElementById('shareExpiresAt').value =
            `${dt.getFullYear()}-${pad(dt.getMonth() + 1)}-${pad(dt.getDate())}T${pad(dt.getHours())}:${pad(dt.getMinutes())}`;
    }

    function clearExpiryPreset() {
        document.getElementById('shareExpiresAt').value = '';
    }

    function loadPermissions() {
        const tbody = document.getElementById('sharePermissionsList');
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-2 text-muted">Loading...</td></tr>';

        fetch(appUrl('/share/permissions?type=' + currentShareType + '&id=' + currentShareId))
            .then(res => res.json())
            .then(data => {
                if (!data.success || data.permissions.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-2 text-muted small">No custom user permissions assigned. Standard role access applies.</td></tr>';
                    return;
                }

                tbody.innerHTML = data.permissions.map(p => `
                    <tr>
                        <td class="fw-semibold mobile-cell-primary">${p.user.name} <span class="text-muted fw-normal">(${p.user.email})</span></td>
                        <td class="text-center" data-label="View">${p.can_view ? '<i class="bi bi-check-lg text-success"></i>' : '<i class="bi bi-x-lg text-muted"></i>'}</td>
                        <td class="text-center" data-label="Download">${p.can_download ? '<i class="bi bi-check-lg text-success"></i>' : '<i class="bi bi-x-lg text-muted"></i>'}</td>
                        <td class="text-center" data-label="Upload">${p.can_upload ? '<i class="bi bi-check-lg text-success"></i>' : '<i class="bi bi-x-lg text-muted"></i>'}</td>
                        <td class="text-center" data-label="Edit">${p.can_edit ? '<i class="bi bi-check-lg text-success"></i>' : '<i class="bi bi-x-lg text-muted"></i>'}</td>
                        <td class="text-center" data-label="Delete">${p.can_delete ? '<i class="bi bi-check-lg text-success"></i>' : '<i class="bi bi-x-lg text-muted"></i>'}</td>
                        <td class="text-end mobile-cell-actions">
                            <button class="btn btn-sm btn-outline-danger py-0 px-2" onclick="revokePermission(${p.user_id})">
                                <i class="bi bi-x-circle me-1 d-md-none"></i><span class="d-md-none">Revoke</span><i class="bi bi-x-circle d-none d-md-inline"></i>
                            </button>
                        </td>
                    </tr>
                `).join('');
            });
    }

    function submitSharePermission() {
        const userId = document.getElementById('shareUserSelect').value;
        if (!userId) {
            alert('Please select a user.');
            return;
        }

        const payload = {
            type: currentShareType,
            id: currentShareId,
            user_id: userId,
            can_view: true,
            can_download: document.getElementById('permDownload').checked,
            can_upload: document.getElementById('permUpload').checked,
            can_edit: document.getElementById('permEdit').checked,
            can_delete: document.getElementById('permDelete').checked,
            can_share: false
        };

        fetch(appUrl('/share/permissions'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                loadPermissions();
            } else {
                alert(data.message || 'Error updating permission.');
            }
        });
    }

    function revokePermission(userId) {
        if (!confirm('Revoke explicit permission for this user?')) return;

        fetch(appUrl('/share/permissions'), {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                type: currentShareType,
                id: currentShareId,
                user_id: userId
            })
        })
        .then(res => res.json())
        .then(() => loadPermissions());
    }

    // Open File Preview Modal
    function openPreviewModal(filename, previewUrl, mimeType, downloadUrl = null, sizeBytes = null, formattedSize = null, fileId = null, canShare = false, publicShareUrl = '') {
        document.getElementById('previewModalTitle').innerText = filename + (formattedSize ? ' (' + formattedSize + ')' : '');
        const newTabBtn = document.getElementById('previewModalNewTab');
        const downloadBtn = document.getElementById('previewModalDownload');
        const shareBtn = document.getElementById('previewModalShare');
        const copyLinkBtn = document.getElementById('previewModalCopyLink');
        if (newTabBtn) {
            newTabBtn.href = previewUrl;
        }
        if (downloadBtn) {
            downloadBtn.href = downloadUrl || previewUrl;
            downloadBtn.style.display = 'inline-flex';
        }
        if (shareBtn) {
            if (canShare && fileId) {
                shareBtn.classList.remove('d-none');
                shareBtn.onclick = () => {
                    const m = bootstrap.Modal.getInstance(document.getElementById('previewModal'));
                    if (m) m.hide();
                    openShareModal('file', fileId, filename);
                };
            } else {
                shareBtn.classList.add('d-none');
            }
        }
        if (copyLinkBtn) {
            if (publicShareUrl) {
                copyLinkBtn.classList.remove('d-none');
                copyLinkBtn.onclick = () => copyShareUrl(publicShareUrl, copyLinkBtn);
            } else {
                copyLinkBtn.classList.add('d-none');
            }
        }

        const body = document.getElementById('previewModalBody');
        const lowerName = filename.toLowerCase();
        const ext = lowerName.includes('.') ? lowerName.split('.').pop() : '';
        const mime = (mimeType || '').toLowerCase();

        // If file is 0 bytes (empty or placeholder), show clear empty state with replacement option
        if (sizeBytes !== null && parseInt(sizeBytes) === 0) {
            body.className = 'modal-body p-5 text-center bg-dark text-light';
            body.innerHTML = `
                <div class="py-4">
                    <div class="mb-3">
                        <i class="bi bi-file-earmark-x text-warning" style="font-size: 4rem;"></i>
                    </div>
                    <h5 class="fw-bold text-white mb-2 text-break">${filename}</h5>
                    <div class="mb-3">
                        <span class="badge bg-danger bg-opacity-25 text-danger border border-danger px-3 py-2">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> Empty Document (0 Bytes)
                        </span>
                    </div>
                    <p class="text-secondary mx-auto mb-4" style="max-width: 480px; font-size: 0.95rem;">
                        This document has a recorded size of 0 Bytes and cannot be rendered in the document previewer.
                        This can occur when an export includes a Google Drive shortcut, or when an upload was interrupted.
                    </p>
                    <div class="d-flex justify-content-center gap-2 flex-wrap">
                        ${fileId ? `
                        <button type="button" class="btn btn-primary" onclick="const m = bootstrap.Modal.getInstance(document.getElementById('previewModal')); if(m) m.hide(); openVersionModal(${fileId}, '${filename.replace(/'/g, "\\'")}')">
                            <i class="bi bi-cloud-arrow-up me-1"></i> Upload Replacement Version
                        </button>
                        ` : ''}
                        <a href="${downloadUrl || previewUrl}" class="btn btn-outline-light" download>
                            <i class="bi bi-download me-1"></i> Download File (0 B)
                        </a>
                    </div>
                </div>
            `;
            new bootstrap.Modal(document.getElementById('previewModal')).show();
            return;
        }

        if (mime.startsWith('image/') || ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp'].includes(ext)) {
            body.className = 'modal-body p-3 text-center bg-dark d-flex align-items-center justify-content-center';
            body.innerHTML = `<img src="${previewUrl}" class="img-fluid rounded shadow" style="max-height: 80vh; max-width: 100%; object-fit: contain;">`;
        } else if (mime === 'application/pdf' || ext === 'pdf') {
            body.className = 'modal-body p-0 text-center bg-dark position-relative';
            if (window.ArklePdfViewer) {
                window.ArklePdfViewer.render(body, previewUrl, {
                    filename: filename,
                    allowDownload: true,
                    maxHeightCss: window.innerWidth < 576 ? 'calc(100dvh - 175px)' : '72vh',
                    fallbackHeightCss: window.innerWidth < 576 ? 'calc(100dvh - 175px)' : '72vh',
                });
            } else {
                body.innerHTML = `<iframe src="${previewUrl}#toolbar=1" width="100%" height="720px" style="border:none; display:block; background:#fff;"></iframe>`;
            }
        } else if (mime.startsWith('video/') || ['mp4', 'webm', 'ogg', 'mov'].includes(ext)) {
            body.className = 'modal-body p-2 p-md-3 text-center bg-dark';
            body.innerHTML = `<video src="${previewUrl}" controls playsinline class="w-100 rounded" style="max-height: 75vh;"></video>`;
        } else if (mime.startsWith('audio/') || ['mp3', 'wav', 'ogg', 'm4a'].includes(ext)) {
            body.className = 'modal-body p-4 p-md-5 text-center bg-dark d-flex align-items-center justify-content-center';
            body.innerHTML = `<audio src="${previewUrl}" controls class="w-100" style="max-width: 480px;"></audio>`;
        } else if (['txt', 'csv', 'json', 'log', 'md', 'html', 'xml'].includes(ext)) {
            body.className = 'modal-body p-0 bg-light';
            body.innerHTML = `<iframe src="${previewUrl}" width="100%" style="height: 70vh; min-height: 360px; border:none; display:block; background:#fff;"></iframe>`;
        } else {
            body.className = 'modal-body p-4 p-md-5 text-center bg-light';
            body.innerHTML = `
                <div class="py-4 py-md-5">
                    <i class="bi bi-file-earmark-break text-muted" style="font-size: 4rem;"></i>
                    <h5 class="fw-bold mt-3 text-break">${filename}</h5>
                    <p class="text-muted">Direct preview is not supported for this file type in browser.</p>
                    <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
                        <a href="${downloadUrl || previewUrl}" class="btn btn-primary">
                            <i class="bi bi-download me-1"></i> Download File
                        </a>
                        <a href="${previewUrl}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary">
                            <i class="bi bi-box-arrow-up-right me-1"></i> Open Raw
                        </a>
                    </div>
                </div>
            `;
        }

        const previewModalEl = document.getElementById('previewModal');
        bootstrap.Modal.getOrCreateInstance(previewModalEl).show();
    }

    // Release PDF.js canvases and tasks when preview modal closes
    document.getElementById('previewModal')?.addEventListener('hidden.bs.modal', function() {
        if (window.ArklePdfViewer) {
            window.ArklePdfViewer.destroy();
        }
        const body = document.getElementById('previewModalBody');
        if (body) body.innerHTML = '';
    });

    // Open Version Modal
    function openVersionModal(fileId, fileName) {
        document.getElementById('versionFileName').innerText = fileName;
        document.getElementById('uploadVersionForm').action = appUrl('/files/' + fileId + '/versions');
        new bootstrap.Modal(document.getElementById('versionModal')).show();
    }

    // Detect ZIP files and alert user about Google Takeout extractor
    const fileInput = document.getElementById('fileInput');
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            const files = fileInput.files;
            let hasZip = false;
            let zipName = '';
            for (let i = 0; i < files.length; i++) {
                if (files[i].name.toLowerCase().endsWith('.zip')) {
                    hasZip = true;
                    zipName = files[i].name;
                    break;
                }
            }
            const alertBox = document.getElementById('takeoutZipDetectedAlert');
            if (hasZip) {
                document.getElementById('detectedZipName').innerText = zipName;
                alertBox.classList.remove('d-none');
            } else {
                alertBox.classList.add('d-none');
            }
        });
    }

    // Resumable Chunked Uploader in File Manager (Supports 10MB to 50GB without server size limit errors)
    const uploadForm = document.getElementById('uploadForm');
    if (uploadForm) {
        uploadForm.addEventListener('submit', function(e) {
            const files = fileInput ? fileInput.files : null;
            if (!files || !files.length) return;

            e.preventDefault();
            const progressBar = document.getElementById('uploadProgressBar');
            const progressContainer = document.getElementById('uploadProgressContainer');
            const statusText = document.getElementById('uploadStatusText');
            const submitBtn = document.getElementById('startUploadBtn');
            const folderId = "{{ $currentFolder?->id }}";

            progressContainer.classList.remove('d-none');
            statusText.classList.remove('d-none');
            submitBtn.disabled = true;

            const CHUNK_SIZE = 4 * 1024 * 1024; // 4MB safe chunks
            let currentFileIndex = 0;

            function processFile(index) {
                if (index >= files.length) {
                    window.arkleActiveUploads = Math.max(0, (window.arkleActiveUploads || 1) - 1);
                    statusText.innerText = 'All file(s) uploaded successfully! Reloading...';
                    progressBar.style.width = '100%';
                    setTimeout(() => window.location.reload(), 1000);
                    return;
                }

                const file = files[index];
                const totalChunks = Math.max(1, Math.ceil(file.size / CHUNK_SIZE));
                const uploadId = 'up_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
                let chunkIndex = 0;

                function uploadChunk() {
                    if (chunkIndex >= totalChunks) {
                        statusText.innerText = `Verified ${file.name}. Moving to next file...`;
                        processFile(index + 1);
                        return;
                    }

                    const start = chunkIndex * CHUNK_SIZE;
                    const end = Math.min(start + CHUNK_SIZE, file.size);
                    const chunkBlob = file.slice(start, end);

                    const formData = new FormData();
                    formData.append('chunk', chunkBlob, `part_${chunkIndex}`);
                    formData.append('upload_id', uploadId);
                    formData.append('chunk_index', chunkIndex);
                    formData.append('total_chunks', totalChunks);
                    formData.append('file_size', file.size);
                    formData.append('original_filename', file.name);
                    if (folderId) {
                        formData.append('folder_id', folderId);
                    }

                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', '{{ route('files.chunk-upload') }}', true);
                    xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
                    xhr.setRequestHeader('Accept', 'application/json');

                    xhr.onload = function() {
                        if (xhr.status === 200) {
                            chunkIndex++;
                            const filePercent = Math.round((chunkIndex / totalChunks) * 100);
                            const overallPercent = Math.round(((index + (chunkIndex / totalChunks)) / files.length) * 100);

                            progressBar.style.width = overallPercent + '%';
                            const mbUploaded = (end / (1024 * 1024)).toFixed(1);
                            const mbTotal = (file.size / (1024 * 1024)).toFixed(1);
                            statusText.innerText = `[${index + 1}/${files.length}] ${file.name}: ${mbUploaded}MB / ${mbTotal}MB (${filePercent}%)`;

                            uploadChunk();
                        } else {
                            let errorMsg = 'Upload failed.';
                            try {
                                const res = JSON.parse(xhr.responseText);
                                errorMsg = res.message || res.error || errorMsg;
                            } catch (e) {
                                errorMsg = `Server error HTTP ${xhr.status}`;
                            }
                            alert(errorMsg);
                            window.arkleActiveUploads = Math.max(0, (window.arkleActiveUploads || 1) - 1);
                            submitBtn.disabled = false;
                        }
                    };

                    xhr.onerror = function() {
                        alert('Network connection interrupted during upload. Please retry.');
                        window.arkleActiveUploads = Math.max(0, (window.arkleActiveUploads || 1) - 1);
                        submitBtn.disabled = false;
                    };

                    xhr.send(formData);
                }

                uploadChunk();
            }

            window.arkleActiveUploads = (window.arkleActiveUploads || 0) + 1;
            processFile(0);
        });
    }

    function toggleFolderExpand(btn, count) {
        const icon = btn.querySelector('i');
        const label = btn.querySelector('.expand-label');
        setTimeout(() => {
            const isExpanded = btn.getAttribute('aria-expanded') === 'true';
            if (isExpanded) {
                icon.className = 'bi bi-chevron-up';
                label.innerText = 'Show less';
            } else {
                icon.className = 'bi bi-chevron-down';
                label.innerText = `+${count} more files`;
            }
        }, 50);
    }

    // Grid vs List View toggle for Folders
    function setDriveView(mode) {
        const gridView = document.getElementById('foldersGridView');
        const listView = document.getElementById('foldersListView');
        const btnGrid = document.getElementById('btnGridView');
        const btnList = document.getElementById('btnListView');

        if (!gridView || !listView) return;

        if (mode === 'list') {
            gridView.classList.add('d-none');
            listView.classList.remove('d-none');
            if (btnGrid) { btnGrid.classList.remove('active', 'btn-primary'); btnGrid.classList.add('btn-outline-secondary'); }
            if (btnList) { btnList.classList.add('active', 'btn-primary'); btnList.classList.remove('btn-outline-secondary'); }
            localStorage.setItem('drive_folders_view', 'list');
        } else {
            listView.classList.add('d-none');
            gridView.classList.remove('d-none');
            if (btnList) { btnList.classList.remove('active', 'btn-primary'); btnList.classList.add('btn-outline-secondary'); }
            if (btnGrid) { btnGrid.classList.add('active', 'btn-primary'); btnGrid.classList.remove('btn-outline-secondary'); }
            localStorage.setItem('drive_folders_view', 'grid');
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const savedMode = localStorage.getItem('drive_folders_view');
        if (savedMode === 'grid') {
            setDriveView('grid');
        } else {
            setDriveView('list');
        }
    });
</script>
@endsection
