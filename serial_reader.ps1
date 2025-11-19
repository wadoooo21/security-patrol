
            Add-Type -AssemblyName System.IO.Ports
            try {
                $port = New-Object System.IO.Ports.SerialPort('COM3', 9600)
                $port.Open()
                Write-Host 'Serial port opened successfully'
                
                while ($true) {
                    if ($port.BytesToRead -gt 0) {
                        $data = $port.ReadLine()
                        Write-Host "RFID:$data"
                    }
                    Start-Sleep -Milliseconds 100
                }
            } catch {
                Write-Host "Error: $($_.Exception.Message)"
            }
        