package com.kazemieh.data.academy.repository

import com.kazemieh.common.AppResult
import com.kazemieh.config.capabilities.FeatureUseCaseGuard
import com.kazemieh.data.common.guardOrError
import com.kazemieh.domain.academy.AdminAcademyRepository
import com.kazemieh.domain.academy.AdminCourseParams
import com.kazemieh.domain.academy.AdminCourseUpdateParams
import com.kazemieh.domain.academy.AdminQuizQuestion
import com.kazemieh.domain.academy.AdminWaitlistEntry
import com.kazemieh.domain.academy.CourseDetail
import com.kazemieh.domain.academy.CourseFormat
import com.kazemieh.domain.academy.CourseSection
import com.kazemieh.domain.academy.CourseSummary
import com.kazemieh.domain.academy.CourseType
import com.kazemieh.domain.academy.Lesson
import com.kazemieh.domain.academy.LessonFile
import com.kazemieh.domain.academy.LessonQuiz
import com.kazemieh.domain.academy.ProjectSubmission
import com.kazemieh.network.academy.AdminAcademyApi
import com.kazemieh.network.academy.dto.AdminAddLessonFileRequestDto
import com.kazemieh.network.academy.dto.AdminCreateCourseRequestDto
import com.kazemieh.network.academy.dto.AdminCreateLessonRequestDto
import com.kazemieh.network.academy.dto.AdminCreateSectionRequestDto
import com.kazemieh.network.academy.dto.AdminReviewProjectRequestDto
import com.kazemieh.network.academy.dto.AdminUpdateCourseRequestDto
import com.kazemieh.network.academy.dto.AdminUpsertLessonQuizRequestDto
import com.kazemieh.network.academy.dto.AdminUpsertQuizRequestDto
import com.kazemieh.network.academy.dto.AdminWaitlistEntryResponse
import com.kazemieh.network.academy.dto.CourseDetailResponse
import com.kazemieh.network.academy.dto.CourseSummaryResponse
import com.kazemieh.network.academy.dto.LessonQuizResponse
import com.kazemieh.network.academy.dto.LessonResponse
import com.kazemieh.network.academy.dto.ProjectSubmissionResponse
import com.kazemieh.network.academy.dto.QuizOptionResponse
import com.kazemieh.network.academy.dto.QuizQuestionResponse
import com.kazemieh.network.academy.dto.SectionResponse
import com.kazemieh.network.common.safeApiCall

class AdminAcademyRepositoryImpl(
    private val api: AdminAcademyApi,
    private val guard: FeatureUseCaseGuard? = null,
) : AdminAcademyRepository {
    override suspend fun uploadMedia(
        fileBytes: ByteArray,
        fileName: String,
    ): AppResult<String> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.uploadMedia(fileBytes, fileName)
            }
        }

    override suspend fun listCourses(): AppResult<List<CourseSummary>> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.listCourses().map { it.toDomain() }
            }
        }

    override suspend fun getCourseDetail(id: Long): AppResult<CourseDetail> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.getCourseDetail(id).toDomain()
            }
        }

    override suspend fun createCourse(params: AdminCourseParams): AppResult<Long> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.createCourse(
                    AdminCreateCourseRequestDto(
                        title = params.title,
                        slug = params.slug,
                        description = params.description,
                        thumbnailUrl = params.thumbnailUrl,
                        instructor = params.instructor,
                        price = params.price,
                        discountedPrice = params.discountedPrice,
                        productId = params.productId,
                        isPublished = params.isPublished,
                        courseType = params.courseType,
                        format = params.format,
                        level = params.level,
                        location = params.location,
                        capacity = params.capacity,
                        jobMarketBadge = params.jobMarketBadge,
                        freeUpdateBadge = params.freeUpdateBadge,
                        instructorBio = params.instructorBio,
                        instructorSkills = params.instructorSkills,
                        requiresProjectSubmission = params.requiresProjectSubmission,
                        cohortStartDate = params.cohortStartDate,
                    ),
                )
            }
        }

    override suspend fun updateCourse(
        id: Long,
        params: AdminCourseUpdateParams,
    ): AppResult<Unit> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.updateCourse(
                    id,
                    AdminUpdateCourseRequestDto(
                        title = params.title,
                        description = params.description,
                        thumbnailUrl = params.thumbnailUrl,
                        instructor = params.instructor,
                        price = params.price,
                        discountedPrice = params.discountedPrice,
                        isPublished = params.isPublished,
                        requiresProjectSubmission = params.requiresProjectSubmission,
                        cohortStartDate = params.cohortStartDate,
                    ),
                )
            }
        }

    override suspend fun deleteCourse(id: Long): AppResult<Unit> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.deleteCourse(id)
            }
        }

    override suspend fun addSection(
        courseId: Long,
        title: String,
        sortOrder: Int,
    ): AppResult<Long> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.addSection(courseId, AdminCreateSectionRequestDto(title = title, sortOrder = sortOrder))
            }
        }

    override suspend fun addLesson(
        courseId: Long,
        sectionId: Long,
        title: String,
        videoUrl: String?,
        durationSeconds: Int,
        sortOrder: Int,
        isFreePreview: Boolean,
        subtitleLanguage: String?,
        subtitleUrl: String?,
    ): AppResult<Long> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                val subtitles =
                    if (!subtitleUrl.isNullOrBlank()) {
                        listOf(
                            com.kazemieh.network.academy.dto.SubtitleTrackResponse(
                                subtitleLanguage.orEmpty(),
                                subtitleUrl,
                            ),
                        )
                    } else {
                        emptyList()
                    }
                api.addLesson(
                    courseId,
                    sectionId,
                    AdminCreateLessonRequestDto(
                        title = title,
                        videoUrl = videoUrl,
                        durationSeconds = durationSeconds,
                        sortOrder = sortOrder,
                        isFreePreview = isFreePreview,
                        subtitles = subtitles,
                    ),
                )
            }
        }

    override suspend fun upsertQuiz(
        courseId: Long,
        title: String,
        passScore: Int,
        questions: List<AdminQuizQuestion>,
    ): AppResult<Unit> =
        guard.guardOrError("academy.quiz") {
            safeApiCall {
                api.upsertQuiz(
                    courseId,
                    AdminUpsertQuizRequestDto(
                        title = title,
                        passScore = passScore,
                        questions =
                            questions.mapIndexed { i, q ->
                                QuizQuestionResponse(
                                    index = i,
                                    text = q.text,
                                    options =
                                        q.options.mapIndexed { oi, opt ->
                                            QuizOptionResponse(text = opt, correct = oi == q.correctIndex)
                                        },
                                )
                            },
                    ),
                )
            }
        }

    override suspend fun listWaitlist(courseId: Long): AppResult<List<AdminWaitlistEntry>> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.listWaitlist(courseId).map { it.toDomain() }
            }
        }

    override suspend fun notifyNextInWaitlist(courseId: Long): AppResult<AdminWaitlistEntry?> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.notifyNextInWaitlist(courseId).entry?.toDomain()
            }
        }

    override suspend fun addLessonFile(
        courseId: Long,
        lessonId: Long,
        fileBytes: ByteArray,
        fileName: String,
        displayName: String,
    ): AppResult<Int> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.addLessonFile(courseId, lessonId, fileBytes, fileName, displayName)
            }
        }

    override suspend fun addLessonFileByLink(
        courseId: Long,
        lessonId: Long,
        name: String,
        url: String,
        sizeLabel: String?,
    ): AppResult<Int> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.addLessonFileByLink(courseId, lessonId, AdminAddLessonFileRequestDto(name = name, url = url, sizeLabel = sizeLabel))
            }
        }

    override suspend fun deleteLessonFile(
        courseId: Long,
        lessonId: Long,
        index: Int,
    ): AppResult<Unit> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.deleteLessonFile(courseId, lessonId, index)
            }
        }

    override suspend fun getLessonQuiz(
        courseId: Long,
        lessonId: Long,
    ): AppResult<LessonQuiz?> =
        guard.guardOrError("academy.quiz") {
            safeApiCall {
                api.getLessonQuiz(courseId, lessonId).quiz?.toDomain()
            }
        }

    override suspend fun upsertLessonQuiz(
        courseId: Long,
        lessonId: Long,
        title: String,
        passScore: Int,
        questions: List<AdminQuizQuestion>,
    ): AppResult<Unit> =
        guard.guardOrError("academy.quiz") {
            safeApiCall {
                api.upsertLessonQuiz(
                    courseId,
                    lessonId,
                    AdminUpsertLessonQuizRequestDto(
                        title = title,
                        passScore = passScore,
                        questions =
                            questions.mapIndexed { i, q ->
                                QuizQuestionResponse(
                                    index = i,
                                    text = q.text,
                                    options =
                                        q.options.mapIndexed { oi, opt ->
                                            QuizOptionResponse(text = opt, correct = oi == q.correctIndex)
                                        },
                                )
                            },
                    ),
                )
            }
        }

    override suspend fun listProjectSubmissions(courseId: Long): AppResult<List<ProjectSubmission>> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.listProjectSubmissions(courseId).map { it.toDomain() }
            }
        }

    override suspend fun reviewProjectSubmission(
        submissionId: Long,
        status: String,
        mentorFeedback: String?,
    ): AppResult<Unit> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.reviewProjectSubmission(submissionId, AdminReviewProjectRequestDto(status = status, mentorFeedback = mentorFeedback))
            }
        }

    private fun AdminWaitlistEntryResponse.toDomain() =
        AdminWaitlistEntry(
            id = id,
            userId = userId,
            notified = notified,
            createdAt = createdAt,
            notifiedAt = notifiedAt,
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
            enrolled = enrolled,
            courseType = CourseType.from(courseType),
            format = CourseFormat.from(format),
            isOnline = isOnline,
            level = level,
            jobMarketBadge = jobMarketBadge,
            freeUpdateBadge = freeUpdateBadge,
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
            resourceFiles = resourceFiles.map { LessonFile(it.name, it.url, it.sizeLabel) },
            hasQuiz = hasQuiz,
            subtitles =
                subtitles.map {
                    com.kazemieh.domain.academy
                        .SubtitleTrack(it.language, it.url)
                },
        )

    private fun LessonQuizResponse.toDomain() =
        LessonQuiz(
            lessonId = lessonId,
            title = title,
            passScore = passScore,
            alreadyPassed = alreadyPassed,
            questions =
                questions.map { q ->
                    com.kazemieh.domain.academy.QuizQuestion(
                        index = q.index,
                        text = q.text,
                        options =
                            q.options.map {
                                com.kazemieh.domain.academy
                                    .QuizOption(it.text)
                            },
                    )
                },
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

    override suspend fun listOrganizations(): AppResult<List<com.kazemieh.domain.academy.Organization>> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.listOrganizations().map { it.toDomain() }
            }
        }

    override suspend fun createOrganization(
        name: String,
        contactEmail: String?,
    ): AppResult<com.kazemieh.domain.academy.Organization> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api
                    .createOrganization(
                        com.kazemieh.network.academy.dto
                            .CreateOrganizationRequestDto(name, contactEmail),
                    ).toDomain()
            }
        }

    override suspend fun buySeats(
        organizationId: Long,
        courseId: Long,
        count: Int,
    ): AppResult<List<com.kazemieh.domain.academy.OrganizationSeat>> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api
                    .buySeats(
                        organizationId,
                        com.kazemieh.network.academy.dto
                            .BuySeatsRequestDto(courseId, count),
                    ).map { it.toDomain() }
            }
        }

    override suspend fun listSeats(organizationId: Long): AppResult<List<com.kazemieh.domain.academy.OrganizationSeat>> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.listSeats(organizationId).map { it.toDomain() }
            }
        }

    override suspend fun assignSeat(
        organizationId: Long,
        courseId: Long,
        email: String,
    ): AppResult<com.kazemieh.domain.academy.OrganizationSeat> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api
                    .assignSeat(
                        organizationId,
                        com.kazemieh.network.academy.dto
                            .AssignSeatRequestDto(courseId, email),
                    ).toDomain()
            }
        }

    override suspend fun listRefundRequests(): AppResult<List<com.kazemieh.domain.academy.AdminCourseRefundRequest>> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api.listRefundRequests().map { it.toDomain() }
            }
        }

    override suspend fun reviewRefundRequest(
        id: Long,
        approve: Boolean,
        adminNote: String?,
    ): AppResult<com.kazemieh.domain.academy.AdminCourseRefundRequest> =
        guard.guardOrError("academy.core") {
            safeApiCall {
                api
                    .reviewRefundRequest(
                        id,
                        com.kazemieh.network.academy.dto
                            .AdminReviewRefundRequestDto(approve, adminNote),
                    ).toDomain()
            }
        }

    private fun com.kazemieh.network.academy.dto.OrganizationResponse.toDomain() =
        com.kazemieh.domain.academy.Organization(
            id = id,
            name = name,
            contactEmail = contactEmail,
            createdAt = createdAt,
        )

    private fun com.kazemieh.network.academy.dto.SeatResponse.toDomain() =
        com.kazemieh.domain.academy.OrganizationSeat(
            id = id,
            organizationId = organizationId,
            courseId = courseId,
            assignedUserId = assignedUserId,
            assignedEmail = assignedEmail,
            assignedAt = assignedAt,
        )

    private fun com.kazemieh.network.academy.dto.AdminCourseRefundRequestResponse.toDomain() =
        com.kazemieh.domain.academy.AdminCourseRefundRequest(
            id = id,
            courseId = courseId,
            courseTitle = courseTitle,
            userId = userId,
            userName = userName,
            amount = amount,
            reason = reason,
            status = status,
            adminNote = adminNote,
            createdAt = createdAt,
            resolvedAt = resolvedAt,
        )
}
