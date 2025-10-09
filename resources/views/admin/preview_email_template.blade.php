@php
    $setting = App\Models\Setting::first();
    $footer = App\Models\Footer::first();
@endphp
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{!!$subject!!}</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <style>
            .email-container {
                max-width: 500px;
                margin: 40px auto;
                padding: 30px;
                background-color: #ffffff;
                border-radius: 12px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
                font-family: 'Inter', sans-serif;
            }
            .email-body {
                border-top: 1px solid #ddd;
            }

            .dynamic-content {
                padding: 0 16px;
                line-height: 1.625;
            }
            a {
                display: inline-block;
                background-color: #008dd2;
                color: #ffffff !important;
                padding: 15px 30px;
                text-decoration: none;
                border-radius: 5px;
                font-weight: bold;
            }
        </style>
    </head>
    <body class="bg-gray-100 p-4">
        <div class="email-container">
            <div class="header">
                @if(!empty($setting?->logo))
                    <img src="{{ asset($setting->logo) }}" alt="Logo" style="height:80px;">
                @endif
            </div>
            <div class="email-body dynamic-content">
                {!! $content !!}
            </div>
            <footer class="main-footer">
                {{ $footer->copyright }}
            </footer>
        </div>
    </body>
</html>
