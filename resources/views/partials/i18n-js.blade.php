@php($i18nJs = app()->getLocale() === 'es' ? [] : (json_decode((string) @file_get_contents(lang_path('js/'.app()->getLocale().'.json')), true) ?: []))
<script type="application/json" id="i18n">@json((object) $i18nJs)</script>
