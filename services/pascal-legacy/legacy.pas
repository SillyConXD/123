program LegacyCSV;

{$mode objfpc}{$H+}

uses
  SysUtils, DateUtils, Process, StrUtils;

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

procedure GenerateAndCopy();
var
  outDir, fn, fullpath, pghost, pgport, pguser, pgpass, pgdb, copyCmd: string;
  f: TextFile;
  ts: string;
  timestamp_str: string;
  voltage_val, temp_val: Double;
  is_active_val: Boolean;
  sensor_id_val: Integer;
  status_text_val: string;
begin
  outDir := GetEnvDef('CSV_OUT_DIR', '/data/csv');
  ts := FormatDateTime('yyyymmdd_hhnnss', Now);
  fn := 'telemetry_' + ts + '.csv';
  fullpath := IncludeTrailingPathDelimiter(outDir) + fn;

  // Generate values with proper types
  timestamp_str := FormatDateTime('yyyy-mm-dd hh:nn:ss.zzz', Now); // Timestamp format
  voltage_val := RandFloat(3.2, 12.6);
  temp_val := RandFloat(-50.0, 80.0);
  is_active_val := Random(2) = 1; // Boolean: ИСТИНА or ЛОЖЬ
  sensor_id_val := Random(1000) + 1; // Integer number
  status_text_val := 'Sensor_' + IntToStr(sensor_id_val) + '_Status'; // Text string

  // write CSV with proper formatting
  AssignFile(f, fullpath);
  Rewrite(f);
  // Header with all columns
  Writeln(f, 'recorded_at,voltage,temp,source_file,is_active,sensor_id,status_text');
  // Data row: timestamp, numeric, numeric, text, boolean (ИСТИНА/ЛОЖЬ), integer, text
  Writeln(f, timestamp_str + ',' +
             FormatFloat('0.00', voltage_val) + ',' +
             FormatFloat('0.00', temp_val) + ',' +
             '"' + fn + '",' +
             IfThen(is_active_val, 'ИСТИНА', 'ЛОЖЬ') + ',' +
             IntToStr(sensor_id_val) + ',' +
             '"' + status_text_val + '"');
  CloseFile(f);

  // COPY into Postgres
  pghost := GetEnvDef('PGHOST', 'db');
  pgport := GetEnvDef('PGPORT', '5432');
  pguser := GetEnvDef('PGUSER', 'monouser');
  pgpass := GetEnvDef('PGPASSWORD', 'monopass');
  pgdb   := GetEnvDef('PGDATABASE', 'monolith');

  // Use psql with COPY FROM PROGRAM for simplicity
  // Here we call psql reading from file
  copyCmd := 'psql "host=' + pghost + ' port=' + pgport + ' user=' + pguser + ' dbname=' + pgdb + '" ' +
             '-c "\copy telemetry_legacy(recorded_at, voltage, temp, source_file, is_active, sensor_id, status_text) FROM ''' + fullpath + ''' WITH (FORMAT csv, HEADER true)"';
  // Mask password via env
  SetEnvironmentVariable('PGPASSWORD', pgpass);
  // Execute
  fpSystem(copyCmd);
  
  // Log to stdout
  WriteLn(StdOut, FormatDateTime('yyyy-mm-dd hh:nn:ss', Now) + ' [INFO] Generated CSV: ' + fn);
  Flush(StdOut);
end;

var period: Integer;
begin
  Randomize;
  period := StrToIntDef(GetEnvDef('GEN_PERIOD_SEC', '300'), 300);
  WriteLn(StdOut, FormatDateTime('yyyy-mm-dd hh:nn:ss', Now) + ' [INFO] Legacy CSV generator started, period: ' + IntToStr(period) + 's');
  Flush(StdOut);
  while True do
  begin
    try
      GenerateAndCopy();
    except
      on E: Exception do
      begin
        WriteLn(StdErr, FormatDateTime('yyyy-mm-dd hh:nn:ss', Now) + ' [ERROR] Legacy error: ' + E.Message);
        Flush(StdErr);
      end;
    end;
    Sleep(period * 1000);
  end;
end.
