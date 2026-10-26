import { Injectable } from '@angular/core';
import { io, Socket } from 'socket.io-client';
import { fromEvent, Observable } from 'rxjs';
@Injectable({
  providedIn: 'root'
})
export class MessageService {

    //private socket: Socket;

  constructor() {

    //this.socket = io('http://localhost:3000');

  }

//    listenForMessages(callback: (message: string) => void) {

//     //this.socket.on('rabbit-message', (message: string) => {
// return this.socket.fromEvent<string>('rabbit-message');
//       //callback(message);

//     });
//  listenForMessages(): Observable<string> {
 
//     return fromEvent<string>(
//     this.socket,
//     'rabbit-message'
//   );

  //}
listenForMessages(){
  return 'hello';
}
  }

  

