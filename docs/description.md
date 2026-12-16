## Instructions:
Please provide the implementation of the Football World Cup Score Board.
## Guidelines:
* Keep the implementation simple and focused. We are not looking for a production-ready distributed system, REST API, Web Service, or Microservice.
* At the same time, treat this as a small part of a longer-lived product rather than a one-off script. Make reasonable design decisions that would allow the solution to evolve as requirements change.
* Be prepared to explain the key design decisions you made, what alternatives you considered, and how you would evolve the solution when requirements change.
* Use an in-memory store for this exercise. The goal is to keep the exercise self -contained and
avoid spending time on infrastructure, databases, or external services.
* Focus on clean design, clear responsibilities, and maintainability. We are particularly interested in the boundaries between components and the assumptions your design makes.
* Consider edge cases and define reasonable behavior where the requirements are ambiguous.
* Focus on quality rather than UI, frameworks, or infrastructure.
* Keep the solution appropriately sized for the problem. We are more interested in your engineering judgement than in the amount of code you produce.

## Football World Cup Score Board
You are working on a sports data company, and we would like you to develop a new Live Football World Cup Score Board that shows matches and scores.

### The board supports the following operations:
1. **Start a game**. When a game starts, it should capture (being initial score 0 - 0):
   a. Home team
   b. Away team
2. **Finish game**. It will remove a match from the scoreboard.
3. **Update score**. Receiving the pair score; home team score and away team score updates a game score.
4. **Get a summary of games by total score**. Those games with the same total score will be returned ordered by the most recently added to our system.

## Example
As an example, being the current data in the system:
a. Mexico - Canada: 0 - 5
b. Spain - Brazil: 10 - 2
c. Germany - France: 2 - 2
d. Uruguay - Italy: 6 - 6
e. Argentina - Australia: 3 - 1

The summary would provide with the following information:
1. Uruguay 6 - Italy 6
2. Spain 10 - Brazil 2
3. Mexico 0 - Canada 5
4. Argentina 3 - Australia 1
5. Germany 2 - France 2
It is up to you, how you prepare solution!