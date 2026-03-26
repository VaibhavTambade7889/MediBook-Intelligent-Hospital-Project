using System.Security.Claims;
using DoctorAppointmentAPI.Data;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace DoctorAppointmentAPI.Controllers;

[Authorize(Policy = "PatientOnly")]
[ApiController]
[Route("api/[controller]")]
public class PaymentController : ControllerBase
{
    private readonly AppDbContext _context;

    public PaymentController(AppDbContext context)
    {
        _context = context;
    }

    private int CurrentUserId => int.Parse(User.FindFirstValue(ClaimTypes.NameIdentifier)!);

    [HttpPost("create-checkout-session")]
    public async Task<IActionResult> CreateCheckoutSession([FromBody] PaymentRequest request)
    {
        var appointment = await _context.Appointments
            .FirstOrDefaultAsync(a => a.AppointmentId == request.AppointmentId && a.PatientId == CurrentUserId);

        if (appointment == null) return NotFound(new { message = "Appointment not found" });

        if (appointment.PaymentStatus == "paid")
            return BadRequest(new { message = "Appointment is already paid" });

        // In a real Stripe integration, you would use:
        // var options = new SessionCreateOptions { ... };
        // var service = new SessionService();
        // Session session = service.Create(options);
        // return Ok(new { url = session.Url });

        // For this project, we'll simulate the checkout URL
        // In a real app, this would redirect to Stripe/Razorpay
        return Ok(new { 
            checkoutUrl = $"/patient/payment-success.html?appointment_id={appointment.AppointmentId}&session_id=cs_test_{Guid.NewGuid()}",
            message = "Checkout session created (Mock)"
        });
    }

    [HttpPost("confirm-payment")]
    public async Task<IActionResult> ConfirmPayment([FromBody] ConfirmPaymentRequest request)
    {
        var appointment = await _context.Appointments
            .FirstOrDefaultAsync(a => a.AppointmentId == request.AppointmentId && a.PatientId == CurrentUserId);

        if (appointment == null) return NotFound();

        // Verify the payment with the gateway here
        // if (VerifyStripeSession(request.SessionId)) { ... }

        appointment.PaymentStatus = "paid";
        appointment.UpdatedAt = DateTime.UtcNow;

        await _context.SaveChangesAsync();

        return Ok(new { message = "Payment confirmed and appointment updated" });
    }
}

public class PaymentRequest
{
    public int AppointmentId { get; set; }
}

public class ConfirmPaymentRequest
{
    public int AppointmentId { get; set; }
    public string SessionId { get; set; } = string.Empty;
}
