using System.ComponentModel.DataAnnotations;
using System.ComponentModel.DataAnnotations.Schema;

namespace DoctorAppointmentAPI.Models.Entities;

[Table("appointments")]
public class Appointment
{
    [Key]
    [Column("appointment_id")]
    public int AppointmentId { get; set; }

    [Column("appointment_number")]
    public string AppointmentNumber { get; set; } = string.Empty;

    [Column("patient_id")]
    public int PatientId { get; set; }

    [Column("doctor_id")]
    public int DoctorId { get; set; }

    [Column("appointment_date")]
    public DateOnly AppointmentDate { get; set; }

    [Column("appointment_time")]
    public TimeOnly AppointmentTime { get; set; }

    [Column("duration_minutes")]
    public int DurationMinutes { get; set; } = 30;

    [Column("status")]
    public string Status { get; set; } = "pending";

    [Column("symptoms")]
    public string? Symptoms { get; set; }

    [Column("notes")]
    public string? Notes { get; set; }

    [Column("prescription")]
    public string? Prescription { get; set; }

    [Column("payment_status")]
    public string PaymentStatus { get; set; } = "pending";

    [Column("payment_amount")]
    public decimal? PaymentAmount { get; set; }

    [Column("created_at")]
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;

    [Column("updated_at")]
    public DateTime UpdatedAt { get; set; } = DateTime.UtcNow;

    // Navigation
    [ForeignKey("PatientId")]
    public User Patient { get; set; } = null!;

    [ForeignKey("DoctorId")]
    public Doctor Doctor { get; set; } = null!;

    public Review? Review { get; set; }
    public ICollection<Prescription> Prescriptions { get; set; } = new List<Prescription>();
}
