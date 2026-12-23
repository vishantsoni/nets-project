<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import SRM Clients - NETS</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f3f4f6; margin: 0; padding: 24px; }
        .max-w { max-width: 640px; margin: 0 auto; background: #fff; padding: 28px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        h1 { font-size: 18px; margin: 0 0 8px 0; font-weight: 600; }
        p.sub { font-size: 13px; color: #6b7280; margin: 0 0 20px 0; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
        input[type=file] { margin-bottom: 16px; padding: 8px; border: 1px solid #d1d5db; border-radius: 6px; width: 100%; }
        .btn { background: #111827; color: #fff; border: none; padding: 10px 20px; border-radius: 6px; font-size: 14px; cursor: pointer; }
        .btn:hover { background: #374151; }
        .btn-outline { background: transparent; border: 1px solid #d1d5db; color: #111827; margin-left: 8px; }
        .btn-outline:hover { background: #f3f4f6; }
        .template-note { font-size: 12px; color: #6b7280; margin-top: 10px; }
        .back { display: inline-block; margin-bottom: 16px; font-size: 13px; color: #2563eb; text-decoration: none; }
        .back:hover { text-decoration: underline; }
        .alert { background: #fef3c7; border: 1px solid #f59e0b; color: #92400e; padding: 10px 12px; border-radius: 6px; margin-bottom: 16px; font-size: 13px; }
        .success { background: #d1fae5; border: 1px solid #10b981; color: #065f46; }
    </style>
</head>
<body>
    <div class="max-w">
        <a class="back" href="{{ route('filament.admin.resources.srm-clients.index') }}">&larr; Back to Clients</a>
        <h1>Import Clients</h1>
        <p class="sub">Upload an .xlsx, .xls or .csv file. Clients are matched by <strong>name + city</strong>: existing ones are updated, new ones are added.</p>

        @if ($errors->any())
            <div class="alert">{{ $errors->first() }}</div>
        @endif
        @if (session('success'))
            <div class="alert success">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('srm-admin.clients.import') }}" enctype="multipart/form-data">
            @csrf
            <label for="file">Select file</label>
            <input type="file" name="file" id="file" accept=".xlsx,.xls,.csv" required>
            <div class="template-note">
                <strong>Template:</strong> <a href="{{ route('srm-admin.clients.template') }}" class="btn-outline" style="padding:6px 12px; font-size:12px;">Download .xlsx template</a><br>
                Columns: name, type, city, town_area, address, principal_director, contact_person, mobile, email, student_strength, assigned_user_email, coordinator_email, products_interest, notes
            </div>
            <button type="submit" class="btn">Import Clients</button>
        </form>
    </div>
</body>
</html>