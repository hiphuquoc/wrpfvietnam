@extends('layouts.admin')
@section('content')
    @php
        $titlePage      = 'Thêm Category Blog mới';
        $submit         = 'admin.categoryBlog.createAndUpdate';
        if(!empty($type)&&$type=='edit'){
            $titlePage  = 'Chỉnh sửa Category BLog';
        }
    @endphp
    <!-- Start: backgroun để chặn thao tác khi đang dịch content ngầm -->
    @include('admin.category.lock')
    <!-- End: backgroun để chặn thao tác khi đang dịch content ngầm -->
    <form id="formAction" class="needs-validation invalid" action="{{ route($submit) }}" method="POST" novalidate enctype="multipart/form-data">
    @csrf
    <input type="hidden" id="seo_id" name="seo_id" value="{{ $itemSeo->id ?? 0 }}" />
    <input type="hidden" id="seo_id_vi" name="seo_id_vi" value="{{ !empty($item->seo->id)&&$type!='copy' ? $item->seo->id : 0 }}" />
    <input type="hidden" id="category_blog_id" name="category_blog_id" value="{{ !empty($item->id)&&$type!='copy' ? $item->id : 0 }}" />
    <input type="hidden" id="language" name="language" value="{{ $language ?? 'vi' }}" />
    <input type="hidden" id="type" name="type" value="{{ $type }}" />
        <div class="pageAdminWithRightSidebar withRightSidebar">
            <div class="pageAdminWithRightSidebar_header" style="z-index:1000;position:relative;">
                <div style="width:100%;margin-bottom:10px;">{{ $titlePage }}</div>
                @if (!empty($switcherLanguages) && !empty($item->id))
                    @include('admin.lang-ui.partials.localeBanner', [
                        'languages' => $switcherLanguages,
                        'statusMap' => $statusMap ?? [],
                        'currentLang' => $currentLang ?? null,
                        'locale' => $language ?? 'vi',
                        'masterLocale' => $masterLocale ?? 'vi',
                        'isMaster' => $isMaster ?? (($language ?? 'vi') === 'vi'),
                        'publicPreviewUrl' => !empty($itemSeo->slug_full) ? url($itemSeo->slug_full) : null,
                        'previewLabel' => 'Xem chuyên mục',
                        'aiEnabled' => $aiEnabled ?? false,
                        'showMasterHorizontalBtn' => true,
                        'localeUrlBuilder' => fn (string $code) => route('admin.categoryBlog.view', ['id' => $item->id, 'language' => $code]),
                    ])
                @else
                    @include('admin.template.languageBox', [
                        'item' => $item,
                        'language' => $language,
                        'routeName' => 'admin.categoryBlog.view',
                    ])
                @endif
            </div>
            
            <!-- Error -->
            @if ($errors->any())
                <ul class="errorList">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            <!-- MESSAGE -->
            @include('admin.template.messageAction')
            
            <div class="pageAdminWithRightSidebar_main">
                <!-- START:: Main content -->
                <div class="pageAdminWithRightSidebar_main_content">
                    <div class="pageAdminWithRightSidebar_main_content_item">
                        <div class="card">
                            <div class="card-header border-bottom">
                                <h4 class="card-title">Thông tin trang</h4>
                            </div>
                            <div class="card-body">

                                @include('admin.categoryBlog.formPage', [
                                    'item'              => !empty($itemSourceToCopy) ? $itemSourceToCopy : $item,
                                    'itemSeo'           => !empty($itemSeoSourceToCopy) ? $itemSeoSourceToCopy : $itemSeo,
                                    'flagCopySource'    => !empty($itemSeoSourceToCopy) ? true : false,
                                ])

                            </div>
                        </div>
                    </div>
                    <div class="pageAdminWithRightSidebar_main_content_item">
                        <div class="card">
                            <div class="card-header border-bottom">
                                <h4 class="card-title">Thông tin SEO</h4>
                            </div>
                            <div class="card-body">

                                @include('admin.form.formSeo', [
                                    'item'              => !empty($itemSourceToCopy) ? $itemSourceToCopy : $item,
                                    'itemSeo'           => !empty($itemSeoSourceToCopy) ? $itemSeoSourceToCopy : $itemSeo,
                                    'flagCopySource'    => !empty($itemSeoSourceToCopy) ? true : false,
                                    'idSeoSource'       => $itemSeoSourceToCopy->id ?? 0
                                ])
                                
                            </div>
                        </div>
                    </div>
                    <!-- nội dung -->
                    @include('admin.form.formFilterContent')
                </div>
                <!-- END:: Main content -->

                <!-- START:: Sidebar content -->
                <div class="pageAdminWithRightSidebar_main_rightSidebar">
                    <!-- action -->
                    @include('admin.form.buttonAction', [
                        'routeBack' => 'admin.categoryBlog.list',
                    ])
                    <!-- action support -->
                    <div class="customScrollBar-y">
                        <!-- Form Upload -->
                        <div class="pageAdminWithRightSidebar_main_rightSidebar_item">
                            @if (($language ?? 'vi') === 'vi')
                                @include('admin.form.formImage')
                            @else
                                <div class="entitySharedBox">
                                    <div class="entitySharedBox_head">
                                        <span class="entitySharedBox_title"><i class="fa-solid fa-lock"></i> Ảnh đại diện &amp; thiết lập dùng chung đồng bộ theo bản gốc VI</span>
                                        @if (!empty($item->id))
                                            <a class="entitySharedBox_link" href="{{ route('admin.categoryBlog.view', ['id' => $item->id, 'language' => 'vi']) }}">Mở bản gốc VI →</a>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                        {{-- <!-- Form Slider -->
                        <div class="pageAdminWithRightSidebar_main_rightSidebar_item">
                            @include('admin.form.formSlider')
                        </div> --}}
                        {{-- <!-- Form Gallery -->
                        <div class="pageAdminWithRightSidebar_main_rightSidebar_item">
                            @include('admin.category.formGallery')
                        </div> --}}
                    </div>
                </div>
                <!-- END:: Sidebar content -->
            </div>
        </div>
    </form>    
    @include('admin.entities._ai_translate_panel', [
        'entityType' => 'article_category',
        'entityId' => $item->id ?? 0,
        'locale' => $language ?? 'vi',
        'masterLocale' => $masterLocale ?? 'vi',
        'isMaster' => $isMaster ?? (($language ?? 'vi') === 'vi'),
        'aiEnabled' => $aiEnabled ?? false,
        'aiConfigUrl' => $aiConfigUrl ?? route('admin.entities.ai.config'),
        'horizontalTargetLocales' => $horizontalTargetLocales ?? [],
    ])
@endsection
@push('modal')
    <!-- modal chọn thumnail -->
    @include('admin.form.formModalChooseLanguageBeforeDeletePage')
@endpush