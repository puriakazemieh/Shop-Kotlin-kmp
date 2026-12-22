package com.kazemieh.data.academy.repository

import com.kazemieh.common.AppResult
import com.kazemieh.config.capabilities.FeatureUseCaseGuard
import com.kazemieh.data.common.guardOrError
import com.kazemieh.domain.academy.AcademyRepository
import com.kazemieh.domain.academy.Certificate
import com.kazemieh.domain.academy.CertificateVerification
import com.kazemieh.domain.academy.CourseDetail
import com.kazemieh.domain.academy.CourseFormat
import com.kazemieh.domain.academy.CourseProgress
import com.kazemieh.domain.academy.CourseRefundRequest
import com.kazemieh.domain.academy.CourseSection
import com.kazemieh.domain.academy.CourseSummary
import com.kazemieh.domain.academy.CourseType
import com.kazemieh.domain.academy.Lesson
import com.kazemieh.domain.academy.LessonFile
import com.kazemieh.domain.academy.LessonQuestion
import com.kazemieh.domain.academy.LessonQuiz
import com.kazemieh.domain.academy.LessonQuizResult
import com.kazemieh.domain.academy.PeerComment
import com.kazemieh.domain.academy.PlacementQuizOption
import com.kazemieh.domain.academy.PlacementQuizQuestion
import com.kazemieh.domain.academy.PlacementQuizResult
import com.kazemieh.domain.academy.ProjectSubmission
import com.kazemieh.domain.academy.Quiz
import com.kazemieh.domain.academy.QuizOption
import com.kazemieh.domain.academy.QuizQuestion
import com.kazemieh.domain.academy.QuizResult
import com.kazemieh.domain.academy.SubtitleTrack
import com.kazemieh.domain.academy.VideoVariant
import com.kazemieh.domain.academy.WaitlistResult
import com.kazemieh.network.academy.AcademyApi
import com.kazemieh.network.academy.dto.CertificateResponse
import com.kazemieh.network.academy.dto.CourseDetailResponse
import com.kazemieh.network.academy.dto.CourseSummaryResponse
import com.kazemieh.network.academy.dto.CreateLessonQuestionRequestDto
import com.kazemieh.network.academy.dto.CreatePeerCommentRequestDto
import com.kazemieh.network.academy.dto.LessonQuestionResponse
import com.kazemieh.network.academy.dto.LessonQuizResponse
import com.kazemieh.network.academy.dto.LessonQuizResultResponse
import com.kazemieh.network.academy.dto.LessonResponse
import com.kazemieh.network.academy.dto.PeerCommentResponse
import com.kazemieh.network.academy.dto.ProgressResponse
import com.kazemieh.network.academy.dto.ProjectSubmissionResponse
import com.kazemieh.network.academy.dto.QuizResponse
import com.kazemieh.network.academy.dto.QuizResultResponse
import com.kazemieh.network.academy.dto.SectionResponse
import com.kazemieh.network.academy.dto.SubmitLessonQuizRequestDto
import com.kazemieh.network.academy.dto.SubmitPlacementQuizRequestDto
import com.kazemieh.network.academy.dto.SubmitQuizRequestDto
import com.kazemieh.network.academy.dto.UpdateProgressRequestDto
import com.kazemieh.network.academy.dto.WaitlistResponse
import com.kazemieh.network.common.safeApiCall

class AcademyRepositoryImpl(
    private val api: AcademyApi,
    private val guard: FeatureUseCaseGuard? = null,
) : AcademyRepository {
    override suspend fun getCourses(): AppResult<List<CourseSummary>> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.getCourses().map { it.toDomain() }
            }
        }

    override suspend fun getCourse(slug: String): AppResult<CourseDetail> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.getCourse(slug).toDomain()
            }
        }

    override suspend fun getMyCourses(): AppResult<List<CourseSummary>> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.getMyCourses().map { it.toDomain() }
            }
        }

    override suspend fun enroll(courseId: Long): AppResult<CourseDetail> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.enroll(courseId).toDomain()
            }
        }

    override suspend fun updateLessonProgress(
        lessonId: Long,
        completed: Boolean?,
        lastPositionSeconds: Int?,
    ): AppResult<CourseProgress> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.updateLessonProgress(lessonId, UpdateProgressRequestDto(completed, lastPositionSeconds)).toDomain()
            }
        }

    override suspend fun getQuiz(courseId: Long): AppResult<Quiz> =
        guard.guardOrError("academy.quiz") {
            safeApiCall {
                api.getQuiz(courseId).toDomain()
            }
        }

    override suspend fun submitQuiz(
        courseId: Long,
        answers: Map<Int, Int>,
    ): AppResult<QuizResult> =
        guard.guardOrError("academy.quiz") {
            safeApiCall {
                api.submitQuiz(courseId, SubmitQuizRequestDto(answers)).toDomain()
            }
        }

    override suspend fun getCertificates(): AppResult<List<Certificate>> =
        guard.guardOrError("academy.certificate") {
            safeApiCall {
                api.getCertificates().map { it.toDomain() }
            }
        }

    override suspend fun joinWaitlist(courseId: Long): AppResult<WaitlistResult> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.joinWaitlist(courseId).toDomain()
            }
        }

    override suspend fun getLessonQuiz(lessonId: Long): AppResult<LessonQuiz> =
        guard.guardOrError("academy.quiz") {
            safeApiCall {
                api.getLessonQuiz(lessonId).toDomain()
            }
        }

    override suspend fun submitLessonQuiz(
        lessonId: Long,
        answers: Map<Int, Int>,
    ): AppResult<LessonQuizResult> =
        guard.guardOrError("academy.quiz") {
            safeApiCall {
                api.submitLessonQuiz(lessonId, SubmitLessonQuizRequestDto(answers)).toDomain()
            }
        }

    override suspend fun submitProject(
        courseId: Long,
        fileBytes: ByteArray,
        fileName: String,
        note: String?,
    ): AppResult<ProjectSubmission> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.submitProject(courseId, fileBytes, fileName, note).toDomain()
            }
        }

    override suspend fun submitProjectByLink(
        courseId: Long,
        fileUrl: String,
        note: String?,
    ): AppResult<ProjectSubmission> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api
                    .submitProjectByLink(
                        courseId,
                        com.kazemieh.network.academy.dto
                            .SubmitProjectRequestDto(fileUrl = fileUrl, note = note),
                    ).toDomain()
            }
        }

    override suspend fun getMyProject(courseId: Long): AppResult<ProjectSubmission?> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.getMyProject(courseId).submission?.toDomain()
            }
        }

    override suspend fun getLessonQuestions(lessonId: Long): AppResult<List<LessonQuestion>> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.getLessonQuestions(lessonId).map { it.toDomain() }
            }
        }

    override suspend fun createLessonQuestion(
        lessonId: Long,
        content: String,
        parentId: Long?,
    ): AppResult<LessonQuestion> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.createLessonQuestion(lessonId, CreateLessonQuestionRequestDto(content, parentId)).toDomain()
            }
        }

    override suspend fun markCourseUpdateSeen(courseId: Long): AppResult<Unit> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.markCourseUpdateSeen(courseId)
            }
        }

    override suspend fun getPeerSubmissions(courseId: Long): AppResult<List<ProjectSubmission>> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.getPeerSubmissions(courseId).map { it.toDomain() }
            }
        }

    override suspend fun getPeerComments(submissionId: Long): AppResult<List<PeerComment>> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.getPeerComments(submissionId).map { it.toDomain() }
            }
        }

    override suspend fun addPeerComment(
        submissionId: Long,
        comment: String,
    ): AppResult<PeerComment> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.addPeerComment(submissionId, CreatePeerCommentRequestDto(comment)).toDomain()
            }
        }

    override suspend fun verifyCertificate(certNumber: String): AppResult<CertificateVerification> =
        guard.guardOrError("academy.certificate") {
            safeApiCall {
                val r = api.verifyCertificate(certNumber)
                CertificateVerification(valid = r.valid, courseTitle = r.courseTitle, certNumber = r.certNumber, issuedAt = r.issuedAt)
            }
        }

    override suspend fun getPlacementQuiz(): AppResult<List<PlacementQuizQuestion>> =
        guard.guardOrError("academy.quiz") {
            safeApiCall {
                api.getPlacementQuiz().questions.map { q ->
                    PlacementQuizQuestion(id = q.id, text = q.text, options = q.options.map { PlacementQuizOption(it.label, it.score) })
                }
            }
        }

    override suspend fun submitPlacementQuiz(answers: List<Int>): AppResult<PlacementQuizResult> =
        guard.guardOrError("academy.quiz") {
            safeApiCall {
                val r = api.submitPlacementQuiz(SubmitPlacementQuizRequestDto(answers))
                PlacementQuizResult(level = r.level, label = r.label)
            }
        }

    override suspend fun requestRefund(
        courseId: Long,
        reason: String?,
    ): AppResult<CourseRefundRequest> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api
                    .requestRefund(
                        courseId,
                        com.kazemieh.network.academy.dto
                            .CourseRefundRequestRequestDto(reason),
                    ).toDomain()
            }
        }

    override suspend fun getMyRefundRequests(): AppResult<List<CourseRefundRequest>> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.getMyRefundRequests().map { it.toDomain() }
            }
        }

    private fun com.kazemieh.network.academy.dto.CourseRefundRequestResponse.toDomain() =
        CourseRefundRequest(
            id = id,
            courseId = courseId,
            courseTitle = courseTitle,
            amount = amount,
            reason = reason,
            status = status,
            adminNote = adminNote,
            createdAt = createdAt,
            resolvedAt = resolvedAt,
        )

    private fun LessonQuestionResponse.toDomain() =
        LessonQuestion(
            id = id,
            userId = userId,
            userName = userName,
            content = content,
            parentId = parentId,
            createdAt = createdAt,
        )

    private fun PeerCommentResponse.toDomain() =
        PeerComment(
            id = id,
            userId = userId,
            userName = userName,
            comment = comment,
            createdAt = createdAt,
        )

    private fun CourseSummaryResponse.toDomain() =
        CourseSummary(
            id = id,
            title = title,
            slug = slug,
            thumbnailUrl = thumbnailUrl,
            instructor = instructor,
            price = price,
            discountedPrice = discountedPrice,
            lessonCount = lessonCount,
            completedLessons = completedLessons,
            progressPercent = progressPercent,
            enrolled = enrolled,
            courseType = CourseType.from(courseType),
            format = CourseFormat.from(format),
            isOnline = isOnline,
            level = level,
            jobMarketBadge = jobMarketBadge,
            freeUpdateBadge = freeUpdateBadge,
            hasUnseenUpdate = hasUnseenUpdate,
        )

    private fun LessonResponse.toDomain() =
        Lesson(
            id = id,
            title = title,
            durationSeconds = durationSeconds,
            isFreePreview = isFreePreview,
            videoUrl = videoUrl,
            completed = completed,
            lastPositionSeconds = lastPositionSeconds,
            videoVariants = videoVariants.map { VideoVariant(it.quality, it.url) },
            resourceFiles = resourceFiles.map { LessonFile(it.name, it.url, it.sizeLabel) },
            hasQuiz = hasQuiz,
            subtitles = subtitles.map { SubtitleTrack(it.language, it.url) },
        )

    private fun SectionResponse.toDomain() =
        CourseSection(
            id = id,
            title = title,
            lessons = lessons.map { it.toDomain() },
        )

    private fun CourseDetailResponse.toDomain() =
        CourseDetail(
            id = id,
            title = title,
            slug = slug,
            description = description,
            thumbnailUrl = thumbnailUrl,
            instructor = instructor,
            price = price,
            discountedPrice = discountedPrice,
            enrolled = enrolled,
            progressPercent = progressPercent,
            sections = sections.map { it.toDomain() },
            courseType = CourseType.from(courseType),
            format = CourseFormat.from(format),
            isOnline = isOnline,
            level = level,
            location = location,
            capacity = capacity,
            seatsTaken = seatsTaken,
            seatsRemaining = seatsRemaining,
            jobMarketBadge = jobMarketBadge,
            freeUpdateBadge = freeUpdateBadge,
            instructorBio = instructorBio,
            instructorSkills = instructorSkills,
            isFull = isFull,
            onWaitlist = onWaitlist,
            productId = productId,
            requiresProjectSubmission = requiresProjectSubmission,
            instructorDiscountCode = instructorDiscountCode,
            totalDurationSeconds = totalDurationSeconds,
            resourceFileCount = resourceFileCount,
            hasUnseenUpdate = hasUnseenUpdate,
            cohortStartDate = cohortStartDate,
        )

    private fun WaitlistResponse.toDomain() = WaitlistResult(courseId = courseId, joined = joined, position = position)

    private fun ProgressResponse.toDomain() =
        CourseProgress(
            courseId = courseId,
            totalLessons = totalLessons,
            completedLessons = completedLessons,
            progressPercent = progressPercent,
        )

    private fun QuizResponse.toDomain() =
        Quiz(
            courseId = courseId,
            title = title,
            passScore = passScore,
            alreadyPassed = alreadyPassed,
            hasQuiz = hasQuiz,
            questions =
                questions.map { q ->
                    QuizQuestion(index = q.index, text = q.text, options = q.options.map { QuizOption(it.text) })
                },
        )

    private fun QuizResultResponse.toDomain() =
        QuizResult(
            courseId = courseId,
            score = score,
            passed = passed,
            passScore = passScore,
            certificateNumber = certificateNumber,
        )

    private fun CertificateResponse.toDomain() =
        Certificate(
            id = id,
            courseId = courseId,
            courseTitle = courseTitle,
            certNumber = certNumber,
            issuedAt = issuedAt,
            userName = userName,
        )

    private fun LessonQuizResponse.toDomain() =
        LessonQuiz(
            lessonId = lessonId,
            title = title,
            passScore = passScore,
            alreadyPassed = alreadyPassed,
            questions =
                questions.map { q ->
                    QuizQuestion(index = q.index, text = q.text, options = q.options.map { QuizOption(it.text) })
                },
        )

    private fun LessonQuizResultResponse.toDomain() =
        LessonQuizResult(
            lessonId = lessonId,
            score = score,
            passed = passed,
            passScore = passScore,
        )

    private fun ProjectSubmissionResponse.toDomain() =
        ProjectSubmission(
            id = id,
            courseId = courseId,
            userId = userId,
            fileUrl = fileUrl,
            note = note,
            status = status,
            mentorFeedback = mentorFeedback,
            submittedAt = submittedAt,
            reviewedAt = reviewedAt,
            userName = userName,
        )
}
