using System.ComponentModel.DataAnnotations;
using System.ComponentModel.DataAnnotations.Schema;

namespace DoctorAppointmentAPI.Models.Entities;

[Table("prescriptions")]
public class Prescription
{
    [Key]
    [Column("prescription_id")]
    public int PrescriptionId { get; set; }

    [Column("appointment_id")]
    public int AppointmentId { get; set; }

    [Column("medication_name")]
    public string MedicationName { get; set; } = string.Empty;

    [Column("dosage")]
    public string? Dosage { get; set; }

    [Column("frequency")]
    public string? Frequency { get; set; }

    [Column("duration")]
    public string? Duration { get; set; }

    [Column("instructions")]
    public string? Instructions { get; set; }

    [Column("created_at")]
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;

    [Column("updated_at")]
    public DateTime UpdatedAt { get; set; } = DateTime.UtcNow;

    // Navigation
    [ForeignKey("AppointmentId")]
    public Appointment? Appointment { get; set; }
}
