program LegacyCSV;

{$mode objfpc}{$H+}

uses
  SysUtils, DateUtils, Process, StrUtils;

type
  TTelemetryRow = record
    recorded_at: TDateTime;
    voltage: Double;
    temp: Double;
    is_nominal: Boolean;
    source_file: string;
  end;

function GetEnvDef(const name, def: string): string;
var v: string;
begin
  v := GetEnvironmentVariable(name);
  if v = '' then Exit(def) else Exit(v);
end;

function RandFloat(minV, maxV: Double): Double;
begin
  Result := minV + Random * (maxV - minV);
end;

function XmlEscape(const s: string): string;
begin
  Result := StringReplace(StringReplace(StringReplace(StringReplace(s, '&', '&amp;', [rfReplaceAll]),
    '<', '&lt;', [rfReplaceAll]), '>', '&gt;', [rfReplaceAll]), '"', '&quot;', [rfReplaceAll]);
end;

function CsvEscape(const s: string): string;
begin
  if (Pos(',', s) > 0) or (Pos('"', s) > 0) then
    Exit('"' + StringReplace(s, '"', '""', [rfReplaceAll]) + '"');
  Exit(s);
end;

procedure WriteUtf8File(const path, body: string);
var f: TextFile;
begin
  AssignFile(f, path);
  Rewrite(f);
  Write(f, body);
  CloseFile(f);
end;

procedure BuildXlsx(const row: TTelemetryRow; const outPath: string);
var
  tmpBase, relsDir, xlDir, xlRelsDir, sheetDir: string;
  tsStr, boolStr: string;
  sheetXml, workbookXml, workbookRels, contentTypes, rootRels: string;
  cmd: string;
begin
  tsStr   := FormatDateTime('yyyy-mm-dd"T"hh:nn:ss"Z"', row.recorded_at);
  boolStr := IfThen(row.is_nominal, '1', '0');

  tmpBase   := IncludeTrailingPathDelimiter(ExtractFilePath(outPath)) + 'xlsx_tmp_' + IntToStr(Random(1000000));
  relsDir   := IncludeTrailingPathDelimiter(tmpBase) + '_rels';
  xlDir     := IncludeTrailingPathDelimiter(tmpBase) + 'xl';
  xlRelsDir := IncludeTrailingPathDelimiter(xlDir) + '_rels';
  sheetDir  := IncludeTrailingPathDelimiter(xlDir) + 'worksheets';

  ForceDirectories(relsDir);
  ForceDirectories(xlDir);
  ForceDirectories(xlRelsDir);
  ForceDirectories(sheetDir);

  contentTypes :=
    '<?xml version="1.0" encoding="UTF-8"?>' +
    '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' +
    '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' +
    '<Default Extension="xml" ContentType="application/xml"/>' +
    '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' +
    '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' +
    '</Types>';

  rootRels :=
    '<?xml version="1.0" encoding="UTF-8"?>' +
    '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' +
    '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' +
    '</Relationships>';

  workbookXml :=
    '<?xml version="1.0" encoding="UTF-8"?>' +
    '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" ' +
    'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' +
    '<sheets><sheet name="Telemetry" sheetId="1" r:id="rId1"/></sheets></workbook>';

  workbookRels :=
    '<?xml version="1.0" encoding="UTF-8"?>' +
    '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' +
    '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' +
    '</Relationships>';

  sheetXml :=
    '<?xml version="1.0" encoding="UTF-8"?>' +
    '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' +
    '<sheetData>' +
    '<row r="1">' +
      '<c r="A1" t="inlineStr"><is><t>recorded_at</t></is></c>' +
      '<c r="B1" t="inlineStr"><is><t>is_nominal</t></is></c>' +
      '<c r="C1" t="inlineStr"><is><t>voltage</t></is></c>' +
      '<c r="D1" t="inlineStr"><is><t>temp</t></is></c>' +
      '<c r="E1" t="inlineStr"><is><t>source_file</t></is></c>' +
    '</row>' +
    '<row r="2">' +
      '<c r="A2" t="inlineStr"><is><t>' + XmlEscape(tsStr) + '</t></is></c>' +
      '<c r="B2" t="b"><v>' + boolStr + '</v></c>' +
      '<c r="C2" t="n"><v>' + FormatFloat('0.00', row.voltage) + '</v></c>' +
      '<c r="D2" t="n"><v>' + FormatFloat('0.00', row.temp) + '</v></c>' +
      '<c r="E2" t="inlineStr"><is><t>' + XmlEscape(row.source_file) + '</t></is></c>' +
    '</row>' +
    '</sheetData></worksheet>';

  WriteUtf8File(tmpBase + '/[Content_Types].xml', contentTypes);
  WriteUtf8File(relsDir + '/.rels', rootRels);
  WriteUtf8File(xlDir + '/workbook.xml', workbookXml);
  WriteUtf8File(xlRelsDir + '/workbook.xml.rels', workbookRels);
  WriteUtf8File(sheetDir + '/sheet1.xml', sheetXml);

  cmd := 'cd "' + tmpBase + '" && zip -q -r "' + outPath + '" .';
  fpSystem(cmd);
  fpSystem('rm -rf "' + tmpBase + '"');
end;

procedure GenerateAndCopy();
var
  outDir, fn, fullCsv, fullXlsx, pghost, pgport, pguser, pgpass, pgdb, copyCmd: string;
  f: TextFile;
  row: TTelemetryRow;
begin
  outDir := GetEnvDef('CSV_OUT_DIR', '/data/csv');
  ForceDirectories(outDir);

  row.recorded_at := NowUTC;
  row.voltage     := RandFloat(3.20, 12.60);
  row.temp        := RandFloat(-50.0, 80.0);
  row.is_nominal  := (row.temp > -40.0) and (row.temp < 60.0) and (row.voltage > 3.5) and (row.voltage < 12.5);

  fn       := 'telemetry_' + FormatDateTime('yyyymmdd_hhnnss', row.recorded_at) + '.csv';
  fullCsv  := IncludeTrailingPathDelimiter(outDir) + fn;
  fullXlsx := IncludeTrailingPathDelimiter(outDir) + ChangeFileExt(fn, '.xlsx');
  row.source_file := fn;

  // CSV
  AssignFile(f, fullCsv);
  Rewrite(f);
  Writeln(f, 'recorded_at,is_nominal,voltage,temp,source_file');
  Writeln(f,
    FormatDateTime('yyyy-mm-dd"T"hh:nn:ss"Z"', row.recorded_at) + ',' +
    (IfThen(row.is_nominal, 'TRUE', 'FALSE')) + ',' +
    FormatFloat('0.00', row.voltage) + ',' +
    FormatFloat('0.00', row.temp) + ',' +
    CsvEscape(row.source_file)
  );
  CloseFile(f);

  // XLSX with the same data
  BuildXlsx(row, fullXlsx);

  // COPY into Postgres
  pghost := GetEnvDef('PGHOST', 'db');
  pgport := GetEnvDef('PGPORT', '5432');
  pguser := GetEnvDef('PGUSER', 'monouser');
  pgpass := GetEnvDef('PGPASSWORD', 'monopass');
  pgdb   := GetEnvDef('PGDATABASE', 'monolith');

  copyCmd := 'psql "host=' + pghost + ' port=' + pgport + ' user=' + pguser + ' dbname=' + pgdb + '" ' +
             '-c "\copy telemetry_legacy(recorded_at, is_nominal, voltage, temp, source_file) ' +
             'FROM ''' + fullCsv + ''' WITH (FORMAT csv, HEADER true)"';
  SetEnvironmentVariable('PGPASSWORD', pgpass);
  fpSystem(copyCmd);
end;

var period: Integer;
begin
  Randomize;
  period := StrToIntDef(GetEnvDef('GEN_PERIOD_SEC', '300'), 300);
  while True do
  begin
    try
      GenerateAndCopy();
    except
      on E: Exception do
        WriteLn('Legacy error: ', E.Message);
    end;
    Sleep(period * 1000);
  end;
end.
