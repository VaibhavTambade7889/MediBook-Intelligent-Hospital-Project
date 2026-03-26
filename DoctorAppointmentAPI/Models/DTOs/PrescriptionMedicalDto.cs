namespace DoctorAppointmentAPI.Models.DTOs;

public class PrescriptionDto
{
    public int? PrescriptionId { get; set; }
    public int AppointmentId { get; set; }
    public string MedicationName { get; set; } = string.Empty;
    public string? Dosage { get; set; }
    public string? Frequency { get; set; }
    public string? Duration { get; set; }
    public string? Instructions { get; set; }
    public DateTime? CreatedAt { get; set; }
}

public class MedicalRecordDto
{
    public int? RecordId { get; set; }
    public int PatientId { get; set; }
    public int DoctorId { get; set; }
    public string Diagnosis { get; set; } = string.Empty;
    public string? Treatment { get; set; }
    public string? LabResults { get; set; }
    public string? Notes { get; set; }
    public DateTime? VisitDate { get; set; }
    public string? PatientName { get; set; }
}
