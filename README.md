# Sirius
### An Intelligent Platform for Helping Students Discover Suitable Technical Specializations

---

## 1. About the Project

Sirius is an interactive guidance platform designed to help high school students, graduates, and students in their early university years discover technical specializations that may align with their interests, abilities, preferences, and career aspirations.

The platform relies on a set of structured assessments that collect information about students from different perspectives. It then analyzes their results to suggest relevant specializations and explain the reasons and factors supporting each recommendation.

Sirius does not aim to make decisions on behalf of students. Instead, it helps them better understand themselves, explore available options, and make more informed academic and career decisions.

---

## 2. Project Objectives

Sirius aims to:

- Help students discover technical fields that are closer to their interests.
- Provide a structured way to explore different technical specializations.
- Identify students' cognitive abilities and strengths.
- Understand students' preferred working and learning styles.
- Explore students' career values and professional aspirations.
- Provide personalized recommendations based on assessment results.
- Help students understand why different specializations are recommended.
- Offer an accessible and clear guidance experience in Arabic.

---

## 3. Main Features

### 3.1 Technical Specialization Discovery

The platform allows students to explore a range of technical specializations through dedicated questions designed to identify the fields they are naturally drawn to.

The specializations are divided into three groups:

**Group A:**
- Computer Science
- Software Engineering
- Artificial Intelligence
- Data Science

**Group B:**
- Cybersecurity
- Information Technology
- Information Systems
- Management Information Systems

**Group C:**
- Computer Engineering
- Graphics and Multimedia
- Business Intelligence
- E-Business

Students' answers are used to identify candidate specializations. The system may then present targeted validation questions to help distinguish between specializations with similar characteristics.

### 3.2 Interests Assessment

This section aims to identify the activities and fields that attract students and understand the types of tasks they enjoy.

Assessment indicators are recorded independently to build a clearer picture of each student's interests.

### 3.3 Cognitive Abilities Assessment

This section includes practical questions designed to explore selected cognitive abilities related to thinking, reasoning, and problem-solving.

The assessment covers:

- Logical Reasoning
- Analytical Reasoning
- Pattern Recognition
- Abstract Reasoning
- Spatial Reasoning

The results help identify aspects of students' cognitive strengths.

### 3.4 Career Values and Aspirations Assessment

This section helps understand the types of work environments students prefer and the values they seek in their future careers.

Examples of the explored aspects include:

- Work independence.
- Career stability.
- Impact and contribution.
- Creativity and innovation.
- Work-style preferences.

### 3.5 Personalized Recommendations

After completing the assessments, students receive suggested specializations accompanied by explanations covering:

- The nature of each specialization.
- The fields and activities associated with it.
- Why it may be suitable for the student.
- The aspects the student may enjoy.
- Skills the student could develop.
- Potential challenges they may encounter.
- Related fields they can explore before making a decision.

---

## 4. Intelligent AI Integration

Sirius uses Artificial Intelligence technologies to provide a more personalized guidance experience.

AI is used for tasks that require language understanding, information analysis, and explanation generation, including:

- Analyzing student responses.
- Supporting the selection of suitable follow-up questions.
- Interpreting assessment results.
- Explaining the reasons behind specialization recommendations.
- Generating personalized explanations in a clear and friendly style.

The AI assistant operates through the backend server. Students do not need to interact with a separate chat interface during the assessment.

### Adaptive Question Selection

The backend calculates the strength of the available evidence and creates a shortlist containing only valid validation questions from the existing question bank.

When a Groq API key is available, the model selects one question from this approved shortlist based on the student's answers and the competing specializations.

The backend then verifies that the selected question ID belongs to the approved list.

The AI model cannot:

- Create new assessment questions.
- Modify existing questions or answer choices.
- Select specializations outside the system's database.

If the API connection fails or the model returns an invalid question ID, the system uses its highest-priority deterministic fallback selection.

If no suitable validation question exists, the assessment continues without generating new content.

---

## 5. Technologies Used

The project relies on web development technologies, including:

| Technology | Purpose |
|---|---|
| PHP | Handling requests and executing server-side operations |
| MySQL | Storing and managing platform data |
| HTML | Building website pages |
| CSS | Designing and styling user interfaces |
| JavaScript | Adding interactivity and dynamic functionality |
| Groq API | Supporting AI-powered functionality |

**Development Environment:** XAMPP is used to run the project locally during development and testing.

---

## 6. System Requirements

To run Sirius locally, you need:

1. A computer running Windows or another compatible operating system.
2. XAMPP.
3. A modern web browser such as Google Chrome.
4. The Sirius project files.
5. The project's SQL database files.
6. A Groq API key for AI-powered functionality.

### Internet Connectivity

- The website and local database can run without an internet connection once the environment has been configured correctly.
- Features that rely on the Groq API require an internet connection.
- The locally hosted website does not require external web hosting to run on your computer.

---

## 7. Installation and Setup

### Step 1: Install XAMPP

Download and install XAMPP on your computer.

After installation:

1. Open the XAMPP Control Panel.
2. Start Apache.
3. Start MySQL.

Make sure both services are running correctly.

### Step 2: Copy the Project

1. Extract the project ZIP file.
2. Locate the `Sirius` project folder.
3. Copy it into the `htdocs` directory inside your XAMPP installation.

Typical path:

```text
C:\xampp\htdocs\sirius
```

### Step 3: Set Up the Database

1. Open your browser.
2. Navigate to:

```text
http://localhost/phpmyadmin
```

3. Create a database named `sirius`.
4. Import the project's SQL database files.

Import `sql/schema.sql`. Alternatively, import `sql/setup.sql` first and then `sql/schema.sql`, following the database setup instructions.

Make sure you import the correct database files that correspond to this project version.

### Step 4: Configure the Database Connection

The project uses environment variables for its configuration.

1. Locate `.env.example` in the project root.
2. Create a copy of the file.
3. Rename the copied file to `.env`.
4. Open `.env` and verify the database settings.

The default local XAMPP settings are commonly:

```env
APP_URL=http://localhost/sirius
DB_DSN=mysql:host=127.0.0.1;dbname=sirius;charset=utf8mb4
DB_USER=root
DB_PASS=
```

Make sure the database name matches the one you created in phpMyAdmin.

### Step 5: Configure Groq API

To enable AI-powered functionality:

1. Obtain an API key from Groq.
2. Open the project's `.env` file.
3. Add your key to the designated environment variable:

```env
GROQ_API_KEY=your_groq_api_key
```

4. Save the changes.

**Important Security Notes:**

- Keep your API key on the server side only.
- Never place the key in JavaScript or HTML files.
- Do not upload the `.env` file containing your actual API key to GitHub.
- Do not share your API key with others.

The project includes `.env.example` as a configuration template. The actual `.env` file should remain private.

### Step 6: Open the Project

After starting Apache and MySQL and configuring the database, open:

```text
http://localhost/sirius/
```

If you use a different project folder name, replace `sirius` in the URL with the actual folder name.

---

## 8. Project Structure

The project is organized into files and directories responsible for different platform components.

The main structure includes:

```text
Sirius/
│
├── api/
│   ├── assistant.php
│   ├── answer.php
│   ├── results.php
│   ├── start.php
│   ├── state.php
│   └── ...
│
├── config/
│   └── config.php
│
├── css/
│   └── style.css
│
├── data/
│   ├── banks.json
│   ├── scoring_config.json
│   └── validation_question_mappings.json
│
├── js/
│   ├── app.js
│   ├── assessment.js
│   ├── assistant.js
│   └── results.js
│
├── source/
│   └── Reference assessment files
│
├── sql/
│   ├── schema.sql
│   ├── setup.sql
│   └── README_AR.md
│
├── src/
│   ├── AI/
│   │   └── TopicGuard.php
│   ├── AdaptiveQuestionSelector.php
│   ├── AssessmentEngine.php
│   ├── AIController.php
│   ├── Database.php
│   ├── GroqClient.php
│   ├── QuestionRepository.php
│   ├── RecommendationEngine.php
│   ├── SessionRepository.php
│   └── SpecializationNarrator.php
│
├── storage/
│   └── results/
│
├── .env.example
├── .gitignore
├── assessment.php
├── index.php
├── results.php
├── specialization.php
├── student.php
├── SCORING_METHODOLOGY_AR.md
├── TEST_REPORT_AR.md
├── README.md
└── README_AR.md
```

---

## 9. Assessment Methodology

Sirius uses five assessment stages to build a broader understanding of each student's profile.

| Assessment Stage | Number of Questions |
|---|---:|
| Technical Specialization Discovery | 6 |
| Adaptive Validation | 0–3 |
| Interests Assessment | 6 |
| Cognitive Abilities Assessment | 9 |
| Career Values Assessment | 7 |

The standard assessment contains 28 questions. Depending on the student's responses and the need for further specialization validation, the total may reach 31 questions.

### 9.1 Technical Specialization Discovery

- The student starts with six general questions: two from each of the three specialization groups.
- The assessment engine balances the groups and varies their order between sessions.
- The question bank contains the updated questions, including E13 and E14 in Group C.
- After the six general questions, the backend evaluates the available evidence and identifies candidate specializations.

### 9.2 Adaptive Validation

- The system may present zero to three validation questions from the V01–V06 question bank.
- Validation questions are displayed only when additional evidence is needed to distinguish between candidate specializations.
- The backend uses predefined mappings to identify valid questions.
- A question is eligible only when its answer choices can distinguish between at least two candidate specializations using existing indicators.
- If no suitable question is available, the system continues without inventing questions or claiming that the distinction has been resolved.

### 9.3 Interests Assessment

- Six independent indicators.
- One question for each indicator.
- Each answer choice has an internal mapping to existing specialization indicators in the Sirius database.

### 9.4 Cognitive Abilities Assessment

- Nine questions in total.
- Two questions for each of the first four cognitive indicators.
- One question for Spatial Reasoning.
- Cognitive results are calculated independently from interests and specialization discovery.
- Cognitive results are not used to exclude students from specializations.

### 9.5 Career Values Assessment

- Seven questions.
- One question for each career-values indicator.
- Career values are included in the student's profile and results report, but they do not contribute to the numerical compatibility score in this version.

### 9.6 Compatibility Calculation

The current assessment model uses the following weights:

| Assessment Component | Weight |
|---|---:|
| Technical Specialization Discovery | 60% |
| Interests Assessment | 25% |
| Cognitive Abilities Assessment | 15% |
| Career Values Assessment | Contextual only |

Within the Technical Specialization Discovery component:

- General questions account for 80%.
- Validation questions account for 20%.
- If no validation questions are presented, the component relies on the general questions alone.
- If validation questions are presented, their share is distributed equally among the questions actually shown.

If a direct mapping is unavailable for a particular assessment dimension and specialization, the system does not invent a score for that dimension. Instead, the available dimension weights are renormalized for that specialization.

**Methodological Notes:**

- The mappings between interests answer choices and specialization indicators are preliminary design mappings based on the meaning of activities and the existing specialization indicators. They should be reviewed by specialists before being considered a standardized psychological assessment tool.
- Spatial Reasoning is currently represented by one question only. Its result should therefore be treated as limited evidence, not as a comprehensive measurement of that ability.
- The reliability adjustment applied to cognitive indicators with limited questions is a preliminary precautionary mechanism, not a psychometric calibration.
- The results are guidance, not a prediction of success or a final judgment about a student's abilities.

For further details, refer to `SCORING_METHODOLOGY_AR.md`.

---

## 10. Security and Data Protection

The project follows important security practices, including:

- Keeping API keys on the server side.
- Avoiding sensitive credentials in frontend files.
- Protecting student data.
- Validating user inputs.
- Using appropriate database connection settings.
- Avoiding the publication of passwords or sensitive connection details.
- Excluding environment files containing real credentials from public repositories.

---

## 11. Testing

The current project version has undergone the following checks:

### Code Validation

- PHP files passed syntax validation using `php -l`.
- JavaScript files passed syntax validation using `node --check`.

### Assessment Simulation

- Twenty synthetic assessment sessions were simulated.
- All simulated sessions completed without question repetition.
- The six specialization discovery questions were distributed as two questions from each group.
- Interests assessment presented six questions.
- Cognitive abilities assessment presented nine questions with a 2/2/2/2/1 distribution.
- Career values assessment presented seven questions.
- Adaptive validation presented one or two questions in the simulation samples, depending on the available evidence and mappings.
- Total questions in those samples ranged from 29 to 30. Depending on validation needs, a session may contain 28 to 31 questions.

### Interface and Functionality Checks

- An option-editing flow was added to support moving forward while reviewing answers without resubmitting unchanged answers or deleting later answers.
- The save-changes button appears only when the selected answer differs from the saved answer.
- CSS rules were added to prevent answer text from shrinking excessively.
- The results page provides personalized Arabic explanations rather than displaying internal indicator names or raw answer text.
- When Groq is unavailable, the server uses fallback explanations. When the API key is available, the system attempts to generate explanations and saves them in the session.

### Testing Limitations

- A live connection using an actual Groq API key has not been tested in the development environment. The actual key should be tested on the user's XAMPP setup.
- XAMPP has not been run on the user's computer from the development environment.
- A final visual test across screen sizes of 360, 390, 768, 1024, and 1440 pixels is still recommended.
- The current assessment mappings and weights are operational design rules, not a standardized psychological assessment.

For additional details, refer to `TEST_REPORT_AR.md`.

---

## 12. Future Development

Potential future improvements include:

- Improving adaptive assessment mechanisms.
- Expanding the question banks.
- Adding new technical specializations.
- Enhancing the accuracy of personalized explanations.
- Developing more detailed assessment reports.
- Adding suggested learning paths for each specialization.
- Further improving the overall user experience and interface.

---

## Conclusion

Sirius aims to make choosing a technical specialization a clearer and more informed journey.

Students should not choose a specialization based only on its name or popularity. Instead, they should have the opportunity to understand their interests, abilities, preferences, and aspirations more deeply.

Through structured assessments, adaptive question selection, and AI-powered explanations, Sirius helps students explore technical paths that may suit them.

**Sirius — Discover Your Direction. Start Your Tech Journey.**
