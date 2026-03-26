using System.ComponentModel.DataAnnotations;
using System.ComponentModel.DataAnnotations.Schema;

namespace DoctorAppointmentAPI.Models.Entities;

[Table("medical_records")]
public class MedicalRecord
{
    [Key]
    [Column("record_id")]
    public int RecordId { get; set; }

    [Column("patient_id")]
    public int PatientId { get; set; }

    [Column("doctor_id")]
    public int DoctorId { get; set; }

    [Column("diagnosis")]
    public string Diagnosis { get; set; } = string.Empty;

    [Column("treatment")]
    public string? Treatment { get; set; }

    [Column("lab_results")]
    public string? LabResults { get; set; }

    [Column("notes")]
    public string? Notes { get; set; }

    [Column("visit_date")]
    public DateTime VisitDate { get; set; } = DateTime.UtcNow;

    [Column("created_at")]
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;

    [Column("updated_at")]
    public DateTime UpdatedAt { get; set; } = DateTime.UtcNow;

    // Navigation
    [ForeignKey("PatientId")]
    public User? Patient { get; set; }

    [ForeignKey("DoctorId")]
    public Doctor? Doctor { get; set; }
}
